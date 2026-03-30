<?php
/**
 * EMA_Importer – handles CSV / Excel file uploads and background chunk processing.
 *
 * Flow:
 *   1. Admin uploads a file → ema_import_upload AJAX action.
 *   2. File is saved to a temp location; a transient stores the path + progress.
 *   3. Every subsequent poll (ema_import_process) reads the next chunk and inserts.
 *   4. On completion the temp file is deleted.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class EMA_Importer {

    /** Allowed MIME types for uploaded files. */
    const ALLOWED_MIME = [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    const CHUNK_ROWS = 500; // rows per AJAX processing chunk

    // ── Upload handler ───────────────────────────────────────────────────────

    /**
     * Validate & save the uploaded file.  Returns import job ID on success.
     *
     * @throws RuntimeException on validation failure.
     */
    public static function handle_upload( array $file ): string {
        // Security: check file extension and MIME.
        $ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
        if ( ! in_array( $ext, [ 'csv', 'xlsx', 'xls' ], true ) ) {
            throw new RuntimeException( __( 'Only CSV and Excel files are allowed.', 'ema' ) );
        }

        $finfo = new finfo( FILEINFO_MIME_TYPE );
        $mime  = $finfo->file( $file['tmp_name'] );
        if ( ! in_array( $mime, self::ALLOWED_MIME, true ) && $ext !== 'csv' ) {
            throw new RuntimeException( __( 'Invalid file type detected.', 'ema' ) );
        }

        // Move to WP uploads directory.
        $upload_dir = wp_upload_dir();
        $dest_dir   = trailingslashit( $upload_dir['basedir'] ) . 'ema-imports/';
        wp_mkdir_p( $dest_dir );

        $job_id   = uniqid( 'ema_', true );
        $dest     = $dest_dir . $job_id . '.' . $ext;

        if ( ! move_uploaded_file( $file['tmp_name'], $dest ) ) {
            throw new RuntimeException( __( 'Could not save the uploaded file.', 'ema' ) );
        }

        // Protect the directory.
        file_put_contents( $dest_dir . '.htaccess', "Deny from all\n" );

        // Count rows for progress reporting.
        $total = self::count_rows( $dest, $ext );

        // Store job metadata in a transient (24-hour expiry).
        set_transient( 'ema_import_' . $job_id, [
            'file'    => $dest,
            'ext'     => $ext,
            'total'   => $total,
            'offset'  => 0,       // next row to process (0-indexed, skips header)
            'inserted'=> 0,
            'batch'   => $job_id,
            'done'    => false,
        ], DAY_IN_SECONDS );

        return $job_id;
    }

    // ── Chunk processor ──────────────────────────────────────────────────────

    /**
     * Process the next chunk for a job.  Called repeatedly via AJAX polling.
     *
     * @return array { inserted, total, offset, done }
     * @throws RuntimeException if job not found.
     */
    public static function process_chunk( string $job_id ): array {
        $key = 'ema_import_' . $job_id;
        $job = get_transient( $key );

        if ( ! $job ) {
            throw new RuntimeException( __( 'Import job not found or expired.', 'ema' ) );
        }
        if ( $job['done'] ) {
            return $job;
        }

        // Read the next chunk of rows.
        $rows = self::read_rows( $job['file'], $job['ext'], $job['offset'], self::CHUNK_ROWS );

        $inserted = 0;
        if ( ! empty( $rows ) ) {
            $inserted = EMA_DB::bulk_insert_subscribers( $rows, $job['batch'] );
        }

        $job['offset']   += count( $rows );
        $job['inserted'] += $inserted;
        $job['done']      = ( count( $rows ) < self::CHUNK_ROWS );

        // Clean up temp file when done.
        if ( $job['done'] && file_exists( $job['file'] ) ) {
            wp_delete_file( $job['file'] );
        }

        set_transient( $key, $job, DAY_IN_SECONDS );

        return $job;
    }

    // ── File reading helpers ─────────────────────────────────────────────────

    private static function count_rows( string $file, string $ext ): int {
        if ( $ext === 'csv' ) {
            $count = 0;
            $fh    = fopen( $file, 'r' );
            while ( fgetcsv( $fh ) !== false ) $count++;
            fclose( $fh );
            return max( 0, $count - 1 ); // exclude header
        }
        // For xlsx, count via a simple XML read.
        return self::count_xlsx_rows( $file );
    }

    /**
     * Read rows from CSV or XLSX, returning an array of associative arrays
     * with at least 'name' and 'email' keys.
     *
     * @param string $file   Full path.
     * @param string $ext    csv | xlsx | xls.
     * @param int    $offset 0-based row offset (after header).
     * @param int    $limit  Max rows to return.
     */
    private static function read_rows( string $file, string $ext, int $offset, int $limit ): array {
        if ( $ext === 'csv' ) {
            return self::read_csv( $file, $offset, $limit );
        }
        return self::read_xlsx( $file, $offset, $limit );
    }

    private static function read_csv( string $file, int $offset, int $limit ): array {
        $rows   = [];
        $fh     = fopen( $file, 'r' );
        $header = null;
        $line   = 0; // current data row index (after header)

        while ( ( $row = fgetcsv( $fh ) ) !== false ) {
            if ( $header === null ) {
                // Normalise header names: lowercase, strip BOM/whitespace.
                $header = array_map( fn( $h ) => strtolower( trim( str_replace( "\xEF\xBB\xBF", '', $h ) ) ), $row );
                continue;
            }
            if ( $line < $offset ) { $line++; continue; }
            if ( count( $rows ) >= $limit ) break;

            $assoc = array_combine( $header, array_pad( $row, count( $header ), '' ) );
            $email = trim( $assoc['email'] ?? '' );
            if ( ! is_email( $email ) ) { $line++; continue; }

            $rows[] = [
                'name'  => sanitize_text_field( $assoc['name'] ?? $assoc['first_name'] ?? '' ),
                'email' => sanitize_email( $email ),
            ];
            $line++;
        }
        fclose( $fh );
        return $rows;
    }

    /**
     * Minimal XLSX reader using PHP's ZipArchive (no external lib required).
     * Reads the shared strings and sheet data directly from the ZIP.
     */
    private static function read_xlsx( string $file, int $offset, int $limit ): array {
        $zip = new ZipArchive();
        if ( $zip->open( $file ) !== true ) return [];

        // Load shared strings.
        $strings = [];
        $ss_xml  = $zip->getFromName( 'xl/sharedStrings.xml' );
        if ( $ss_xml ) {
            $ss_dom = new DOMDocument();
            @$ss_dom->loadXML( $ss_xml );
            foreach ( $ss_dom->getElementsByTagName( 'si' ) as $si ) {
                $strings[] = $si->textContent;
            }
        }

        // Load sheet1.
        $sheet_xml = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
        $zip->close();
        if ( ! $sheet_xml ) return [];

        $dom = new DOMDocument();
        @$dom->loadXML( $sheet_xml );
        $rows_dom = $dom->getElementsByTagName( 'row' );

        $header = null;
        $rows   = [];
        $line   = 0;

        foreach ( $rows_dom as $row_el ) {
            $cells = [];
            foreach ( $row_el->getElementsByTagName( 'c' ) as $cell ) {
                $type  = $cell->getAttribute( 't' );
                $v_els = $cell->getElementsByTagName( 'v' );
                $val   = $v_els->length > 0 ? $v_els->item(0)->nodeValue : '';
                // Shared string reference.
                if ( $type === 's' && isset( $strings[ (int) $val ] ) ) {
                    $val = $strings[ (int) $val ];
                }
                $cells[] = $val;
            }

            if ( $header === null ) {
                $header = array_map( 'strtolower', array_map( 'trim', $cells ) );
                continue;
            }
            if ( $line < $offset ) { $line++; continue; }
            if ( count( $rows ) >= $limit ) break;

            $assoc = array_combine( $header, array_pad( $cells, count( $header ), '' ) );
            $email = trim( $assoc['email'] ?? '' );
            if ( ! is_email( $email ) ) { $line++; continue; }

            $rows[] = [
                'name'  => sanitize_text_field( $assoc['name'] ?? $assoc['first_name'] ?? '' ),
                'email' => sanitize_email( $email ),
            ];
            $line++;
        }
        return $rows;
    }

    private static function count_xlsx_rows( string $file ): int {
        $zip = new ZipArchive();
        if ( $zip->open( $file ) !== true ) return 0;
        $sheet_xml = $zip->getFromName( 'xl/worksheets/sheet1.xml' );
        $zip->close();
        if ( ! $sheet_xml ) return 0;
        $dom = new DOMDocument();
        @$dom->loadXML( $sheet_xml );
        return max( 0, $dom->getElementsByTagName( 'row' )->length - 1 );
    }
}
