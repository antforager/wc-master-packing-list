<?php
/**
 * PDF Generator Class
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class WC_MPL_PDF_Generator {

    /**
     * Generate PDF
     */
    public function generate($orders, $aggregated_items) {
        // Check if we have TCPDF available
        if (class_exists('TCPDF')) {
            $this->generate_with_tcpdf($orders, $aggregated_items);
        } else {
            // Fallback: Generate HTML that browser can print to PDF
            $this->generate_html_pdf($orders, $aggregated_items);
        }
    }

    /**
     * Generate PDF using TCPDF
     */
    private function generate_with_tcpdf($orders, $aggregated_items) {
        // Initialize TCPDF
        $pdf = new TCPDF('L', 'mm', 'LETTER', true, 'UTF-8', false);

        // Set document information
        $pdf->SetCreator('WooCommerce Master Packing List');
        $pdf->SetAuthor(sanitize_text_field(get_bloginfo('name')));
        $pdf->SetTitle('Master Packing List');
        $pdf->SetSubject('Processing Orders Packing List');

        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Set margins
        $pdf->SetMargins(15, 15, 15);
        $pdf->SetAutoPageBreak(true, 15);

        // Add a page
        $pdf->AddPage();

        // Set font
        $pdf->SetFont('helvetica', '', 10);

        // Generate HTML content
        $html = $this->generate_html_content($orders, $aggregated_items);

        // Print text using writeHTMLCell()
        $pdf->writeHTML($html, true, false, true, false, '');

        // Close and output PDF document
        $filename = sanitize_file_name('master-packing-list-' . gmdate('Y-m-d-His') . '.pdf');
        $pdf->Output($filename, 'D');
        exit;
    }

    /**
     * Generate HTML for PDF (fallback method)
     */
    private function generate_html_pdf($orders, $aggregated_items) {
        // Set headers for download
        $filename = sanitize_file_name('master-packing-list-' . gmdate('Y-m-d-His') . '.html');
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . esc_attr($filename) . '"');
        header('Cache-Control: max-age=0');

        // Generate HTML content
        $html = $this->generate_html_content($orders, $aggregated_items, true);

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is properly escaped in generate_html_content()
        echo $html;
        exit;
    }

    /**
     * Generate HTML content for the packing list
     */
    private function generate_html_content($orders, $aggregated_items, $standalone = false) {
        $html = '';

        if ($standalone) {
            $html .= '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Master Packing List</title>
    <style>
        @page {
            size: letter landscape;
            margin: 0.5in;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 20px;
        }
        h1 {
            font-size: 24px;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid #000;
        }
        .summary {
            background: #f5f5f5;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 20px;
        }
        .summary p {
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th {
            background: #333;
            color: white;
            padding: 8px;
            text-align: left;
            border: 1px solid #000;
            font-weight: bold;
        }
        td {
            padding: 6px;
            border: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .col-quantity {
            text-align: center;
            font-weight: bold;
        }
        .col-orders {
            font-size: 10px;
        }
    </style>
</head>
<body>';
        }

        $html .= '<h1>Master Packing List</h1>';

        $html .= '<div class="summary">';
        $html .= '<p>';
        $html .= '<strong>Total Orders:</strong> ' . absint(count($orders)) . ' &nbsp;&nbsp;|&nbsp;&nbsp; ';
        $html .= '<strong>Total Unique Items:</strong> ' . absint(count($aggregated_items)) . ' &nbsp;&nbsp;|&nbsp;&nbsp; ';
        $html .= '<strong>Generated:</strong> ' . esc_html(current_time('F j, Y g:i a'));
        $html .= '</p>';
        $html .= '</div>';

        if (!empty($aggregated_items)) {
            $html .= '<table>';
            $html .= '<thead>';
            $html .= '<tr>';
            $html .= '<th>SKU</th>';
            $html .= '<th>Product Name</th>';
            $html .= '<th>Total Quantity</th>';
            $html .= '<th>Order #s</th>';
            $html .= '</tr>';
            $html .= '</thead>';
            $html .= '<tbody>';

            foreach ($aggregated_items as $item) {
                $html .= '<tr>';
                $html .= '<td>' . esc_html($item['sku'] ? $item['sku'] : '—') . '</td>';
                $html .= '<td>' . esc_html($item['name']) . '</td>';
                $html .= '<td class="col-quantity">' . absint($item['quantity']) . '</td>';

                $order_numbers = array_map(function($order_info) {
                    return '#' . absint($order_info['order_number']);
                }, $item['orders']);

                $html .= '<td class="col-orders">' . esc_html(implode(', ', $order_numbers)) . '</td>';
                $html .= '</tr>';
            }

            $html .= '</tbody>';
            $html .= '</table>';
        } else {
            $html .= '<p>No processing orders found.</p>';
        }

        if ($standalone) {
            $html .= '</body>
</html>';
        }

        return $html;
    }
}
