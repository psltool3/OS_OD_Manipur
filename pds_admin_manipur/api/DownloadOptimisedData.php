<?php

ini_set('memory_limit', '512M');
set_time_limit(120);

require('../util/Connection.php');
require '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Check if format is specified in GET request
if (isset($_GET['format'])) {
    $format = strtolower(trim($_GET['format']));

    $columns = ["scenario","from","from_state","from_id","from_name","from_district","from_lat","from_long","to","to_state","to_id","to_name","to_district","to_lat","to_long","commodity","quantity","distance","Remarks"];
    $columns_pdf = ["scenario","from","from_id","from_name","from_district","from_lat","from_long","to","to_id","to_name","to_district","to_lat","to_long","commodity","quantity","distance","Remarks"];

    $month = "";
    $year = "";
    if (isset($_GET['month']) && $_GET['month'] != '') {
        $parts = explode('_', $_GET['month']);
        if (count($parts) >= 2) {
            $month = $parts[0];
            $year = $parts[1];
        }
    }

    $id = "";
    if ($month != "" && $year != "") {
        $query = "SELECT * FROM optimised_table WHERE month='$month' AND year='$year'";
        $result = mysqli_query($con, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $id = $row['id'];
        }
    }

    if (empty($id)) {
        $query = "SELECT * FROM optimised_table ORDER BY last_updated DESC LIMIT 1";
        $result = mysqli_query($con, $query);
        if ($result && mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            $id = $row['id'];
            $month = $row['month'];
            $year = $row['year'];
        }
    }

    $tablename = "optimiseddata_" . $id;

    // Check if table exists
    $table_check = mysqli_query($con, "SHOW TABLES LIKE '$tablename'");
    if (!$table_check || mysqli_num_rows($table_check) == 0) {
        die("Table does not exist");
    }

    $district = isset($_GET['district']) ? trim($_GET['district']) : '';
    $reviewed = isset($_GET['reviewed']) ? trim($_GET['reviewed']) : '';
    $approved = isset($_GET['approved']) ? trim($_GET['approved']) : '';
    $from_id = isset($_GET['fromid']) ? trim($_GET['fromid']) : '';
    $to_id = isset($_GET['toid']) ? trim($_GET['toid']) : '';

    $where = [];
    if (!empty($district) && strtolower($district) !== 'all') {
        $district_escaped = mysqli_real_escape_string($con, $district);
        $where[] = "to_district='$district_escaped'";
    }

    if ($reviewed == 'reviewed') {
        $where[] = "approve_district='yes'";
    } else if ($reviewed == 'notreviewed') {
        $where[] = "(approve_district='' OR approve_district IS NULL)";
    }

    if ($approved == 'approved') {
        $where[] = "approve_admin='yes'";
    } else if ($approved == 'notapproved') {
        $where[] = "(approve_admin='no' OR approve_admin='' OR approve_admin IS NULL)";
    }

    if (!empty($from_id)) {
        $from_id_escaped = mysqli_real_escape_string($con, $from_id);
        $where[] = "from_id='$from_id_escaped'";
    }

    if (!empty($to_id)) {
        $to_id_escaped = mysqli_real_escape_string($con, $to_id);
        $where[] = "to_id='$to_id_escaped'";
    }

    $whereClause = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";
    $query = "SELECT * FROM " . $tablename . $whereClause;
    $result = mysqli_query($con, $query);
    $numrows = $result ? mysqli_num_rows($result) : 0;

    // Pre-cache warehouses for lookup
    $warehouses = [];
    $res_wh = mysqli_query($con, "SELECT id, name, latitude, longitude, district FROM warehouse");
    if ($res_wh) {
        while ($wh = mysqli_fetch_assoc($res_wh)) {
            $warehouses[$wh['id']] = $wh;
        }
    }

    $tableData = array();
    $tableData_pdf = array();
    array_push($tableData, $columns);
    array_push($tableData_pdf, $columns_pdf);

    if ($numrows > 0) {
        while ($row = mysqli_fetch_array($result)) {
            if ($row['new_id_admin'] != null && $row['new_id_admin'] != "" && $row['new_id_admin'] != "0") {
                $new_id = $row['new_id_admin'];
                if (isset($warehouses[$new_id])) {
                    $row["from_lat"] = $warehouses[$new_id]['latitude'];
                    $row["from_long"] = $warehouses[$new_id]['longitude'];
                    $row["from_district"] = $warehouses[$new_id]['district'];
                } else {
                    $query_warehouse = "SELECT latitude, longitude, district FROM warehouse WHERE id='$new_id'";
                    $result_warehouse = mysqli_query($con, $query_warehouse);
                    if ($result_warehouse && mysqli_num_rows($result_warehouse) > 0) {
                        $row_warehouse = mysqli_fetch_assoc($result_warehouse);
                        $warehouses[$new_id] = $row_warehouse;
                        $row["from_lat"] = $row_warehouse['latitude'];
                        $row["from_long"] = $row_warehouse['longitude'];
                        $row["from_district"] = $row_warehouse['district'];
                    }
                }
                $row["from_id"] = $row['new_id_admin'];
                $row["from_name"] = $row['new_name_admin'];
                $row["distance"] = $row['new_distance_admin'];
            } else if (($row['new_id_district'] != null && $row['new_id_district'] != "" && $row['new_id_district'] != "0") && ((isset($row['district_change_approve']) && $row['district_change_approve'] == "yes") || ($row['approve_admin'] == "yes" && (!isset($row['district_change_approve']) || $row['district_change_approve'] != "no")))) {
                $new_id = $row['new_id_district'];
                if (isset($warehouses[$new_id])) {
                    $row["from_lat"] = $warehouses[$new_id]['latitude'];
                    $row["from_long"] = $warehouses[$new_id]['longitude'];
                    $row["from_district"] = $warehouses[$new_id]['district'];
                } else {
                    $query_warehouse = "SELECT latitude, longitude, district FROM warehouse WHERE id='$new_id'";
                    $result_warehouse = mysqli_query($con, $query_warehouse);
                    if ($result_warehouse && mysqli_num_rows($result_warehouse) > 0) {
                        $row_warehouse = mysqli_fetch_assoc($result_warehouse);
                        $warehouses[$new_id] = $row_warehouse;
                        $row["from_lat"] = $row_warehouse['latitude'];
                        $row["from_long"] = $row_warehouse['longitude'];
                        $row["from_district"] = $row_warehouse['district'];
                    }
                }
                $row["from_id"] = $row['new_id_district'];
                $row["from_name"] = $row['new_name_district'];
                $row["distance"] = $row['new_distance_district'];
            }

            // Populate Remarks from Reason for not Approve (reason_admin, or fallback to reason_district)
            $remarks = !empty($row['reason_admin']) ? $row['reason_admin'] : (!empty($row['reason_district']) ? $row['reason_district'] : '');
            $row["Remarks"] = $remarks;

            $temp = array();
            for ($i = 0; $i < count($columns); $i++) {
                array_push($temp, isset($row[$columns[$i]]) ? $row[$columns[$i]] : '');
            }

            $temp_pdf = array();
            for ($i = 0; $i < count($columns_pdf); $i++) {
                array_push($temp_pdf, isset($row[$columns_pdf[$i]]) ? $row[$columns_pdf[$i]] : '');
            }

            array_push($tableData, $temp);
            array_push($tableData_pdf, $temp_pdf);
        }
    }

    $filename = 'Optimise_Plan_Leg2_' . date('Y-m-d');

    function outputCSV($data) {
        $output = fopen('php://output', 'w');
        foreach ($data as $row) {
            fputcsv($output, $row, ",", '"', "");
        }
        fclose($output);
    }

    switch ($format) {
        case 'csv':
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            outputCSV($tableData);
            break;

        case 'xlsx':
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            $rowIndex = 1;
            foreach ($tableData as $rowData) {
                $columnIndex = 1;
                foreach ($rowData as $value) {
                    $sheet->setCellValueByColumnAndRow($columnIndex, $rowIndex, $value);
                    $columnIndex++;
                }
                $rowIndex++;
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            header('Cache-Control: max-age=0');

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            break;

        case 'pdf':
            require('fpdf/fpdf.php');

            $pdf = new FPDF('L', 'mm', 'A4');
            $pdf->SetMargins(8.5, 8, 8.5);
            $pdf->SetAutoPageBreak(false);
            $pdf->AddPage();

            $headerLabelsMap = [
                "scenario" => "Scenario",
                "from" => "From",
                "from_id" => "From ID",
                "from_name" => "From Name",
                "from_district" => "From Dist",
                "from_lat" => "From Lat",
                "from_long" => "From Long",
                "to" => "To",
                "to_id" => "To ID",
                "to_name" => "To Name",
                "to_district" => "To Dist",
                "to_lat" => "To Lat",
                "to_long" => "To Long",
                "commodity" => "Commodity",
                "quantity" => "Qty(Qtl)",
                "distance" => "Dist(Km)",
                "Remarks" => "Remarks",
                "status" => "Status"
            ];

            // Column width allocation for PDF (total: 280mm, with 40mm fixed width for Remarks)
            $colWidthMap = [
                "scenario" => 15,
                "from" => 9,
                "from_id" => 15,
                "from_name" => 22,
                "from_district" => 15,
                "from_lat" => 13,
                "from_long" => 13,
                "to" => 8,
                "to_id" => 20,
                "to_name" => 30,
                "to_district" => 15,
                "to_lat" => 13,
                "to_long" => 13,
                "commodity" => 14,
                "quantity" => 13,
                "distance" => 12,
                "Remarks" => 40, // FIXED WIDTH FOR REMARKS
                "status" => 13
            ];

            $pdfHeaders = [];
            $colWidths = [];
            foreach ($columns_pdf as $colKey) {
                $pdfHeaders[] = $headerLabelsMap[$colKey] ?? $colKey;
                $colWidths[] = $colWidthMap[$colKey] ?? 14;
            }

            // Center table horizontally on page
            $totalTableWidth = array_sum($colWidths);
            $pageWidth = $pdf->GetPageWidth();
            $horizontalMargin = max(5, ($pageWidth - $totalTableWidth) / 2);
            $pdf->SetMargins($horizontalMargin, 8, $horizontalMargin);
            $pdf->SetXY($horizontalMargin, 8);

            if (!function_exists('getWrappedLines')) {
                function getWrappedLines($pdf, $text, $width) {
                    $text = trim((string)$text);
                    if ($text === '') {
                        return [''];
                    }
                    $paragraphs = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
                    $lines = [];
                    foreach ($paragraphs as $para) {
                        $words = preg_split('/\s+/', $para);
                        $currentLine = '';
                        foreach ($words as $word) {
                            if ($word === '') continue;
                            if ($pdf->GetStringWidth($word) > $width - 1.5) {
                                if ($currentLine !== '') {
                                    $lines[] = $currentLine;
                                    $currentLine = '';
                                }
                                $sub = '';
                                for ($c = 0; $c < strlen($word); $c++) {
                                    $char = $word[$c];
                                    if ($pdf->GetStringWidth($sub . $char) <= $width - 1.5) {
                                        $sub .= $char;
                                    } else {
                                        if ($sub !== '') $lines[] = $sub;
                                        $sub = $char;
                                    }
                                }
                                $currentLine = $sub;
                                continue;
                            }
                            $testLine = ($currentLine === '') ? $word : $currentLine . ' ' . $word;
                            if ($pdf->GetStringWidth($testLine) <= $width - 1.5) {
                                $currentLine = $testLine;
                            } else {
                                if ($currentLine !== '') {
                                    $lines[] = $currentLine;
                                }
                                $currentLine = $word;
                            }
                        }
                        if ($currentLine !== '') {
                            $lines[] = $currentLine;
                        }
                    }
                    return count($lines) > 0 ? $lines : [''];
                }
            }

            if (!function_exists('printPdfRow')) {
                function printPdfRow($pdf, $row, $colWidths, $isHeader = false, $rowIdx = 0, $headerRow = []) {
                    $fontSize = $isHeader ? 6 : 5.8;
                    $fontStyle = $isHeader ? 'B' : '';
                    $lineHeight = 3.2;
                    $minHeight = $isHeader ? 7.5 : 6;

                    $pdf->SetFont('Arial', $fontStyle, $fontSize);

                    $cellLines = [];
                    $maxLines = 1;
                    foreach ($row as $idx => $val) {
                        $w = $colWidths[$idx] ?? 14;
                        $lines = getWrappedLines($pdf, $val, $w);
                        $cellLines[$idx] = $lines;
                        if (count($lines) > $maxLines) {
                            $maxLines = count($lines);
                        }
                    }

                    $rowHeight = max($minHeight, ($maxLines * $lineHeight) + 2.5);

                    // Auto page break with header repetition
                    if ($pdf->GetY() + $rowHeight > $pdf->GetPageHeight() - 10) {
                        $pdf->AddPage();
                        if (!empty($headerRow)) {
                            printPdfRow($pdf, $headerRow, $colWidths, true, 0, $headerRow);
                        }
                    }

                    $startX = $pdf->GetX();
                    $startY = $pdf->GetY();

                    if ($isHeader) {
                        $pdf->SetFillColor(218, 232, 252);
                        $pdf->SetTextColor(20, 30, 55);
                        $pdf->SetDrawColor(160, 180, 210);
                    } else {
                        if ($rowIdx % 2 == 1) {
                            $pdf->SetFillColor(248, 250, 252);
                        } else {
                            $pdf->SetFillColor(255, 255, 255);
                        }
                        $pdf->SetTextColor(30, 30, 30);
                        $pdf->SetDrawColor(210, 215, 225);
                    }

                    $currentX = $startX;
                    foreach ($row as $idx => $val) {
                        $w = $colWidths[$idx] ?? 14;
                        $pdf->Rect($currentX, $startY, $w, $rowHeight, 'DF');

                        $lines = $cellLines[$idx];
                        $textBlockHeight = count($lines) * $lineHeight;
                        $textStartY = $startY + ($rowHeight - $textBlockHeight) / 2;

                        $pdf->SetFont('Arial', $fontStyle, $fontSize);
                        foreach ($lines as $lIdx => $lText) {
                            $pdf->SetXY($currentX + 0.5, $textStartY + ($lIdx * $lineHeight));
                            $pdf->Cell($w - 1, $lineHeight, $lText, 0, 0, 'C');
                        }

                        $currentX += $w;
                    }

                    $pdf->SetXY($startX, $startY + $rowHeight);
                }
            }

            // Print header row
            printPdfRow($pdf, $pdfHeaders, $colWidths, true, 0, $pdfHeaders);

            // Print data rows
            for ($i = 1; $i < count($tableData_pdf); $i++) {
                printPdfRow($pdf, $tableData_pdf[$i], $colWidths, false, $i - 1, $pdfHeaders);
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment;filename="' . $filename . '.pdf"');
            echo $pdf->Output('S');
            break;

        default:
            echo 'Error : Invalid format specified.';
            break;
    }
} else {
    echo 'Error : Please specify a format in the GET request (e.g., ?format=csv).';
}

exit();
