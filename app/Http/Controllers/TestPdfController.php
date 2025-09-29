<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TestPdfController extends Controller
{
    public function testPdf()
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Test PDF</title>
            <style>
                body { font-family: DejaVu Sans, sans-serif; }
            </style>
        </head>
        <body>
            <h1>Test PDF Simple</h1>
            <p>Ceci est un test pour vérifier la génération de PDF.</p>
            <p>Date: ' . date('d/m/Y H:i') . '</p>
        </body>
        </html>';

        try {
            $pdf = Pdf::loadHTML($html);
            return $pdf->download('test.pdf');
        } catch (\Exception $e) {
            return response('Erreur: ' . $e->getMessage(), 500);
        }
    }

    public function testDashboardPdf()
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Test Dashboard PDF</title>
            <style>
                body { font-family: DejaVu Sans, sans-serif; margin: 20px; }
                h1 { color: #333; font-size: 24px; }
                .stat { background: #f0f0f0; padding: 15px; margin: 10px 0; border-radius: 5px; }
            </style>
        </head>
        <body>
            <h1>Rapport Dashboard - Test</h1>
            <p>Genere le: ' . date('d/m/Y H:i') . '</p>
            
            <div class="stat">
                <strong>Ventes du Jour:</strong> 125,000 XOF
            </div>
            <div class="stat">
                <strong>Clients Enregistres:</strong> 45
            </div>
            <div class="stat">
                <strong>Produits Stock Bas:</strong> 3
            </div>
            
            <h2>Ventes Recentes</h2>
            <table border="1" style="width:100%; border-collapse:collapse;">
                <tr>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Montant</th>
                </tr>
                <tr>
                    <td>Client Test 1</td>
                    <td>28/09/2025</td>
                    <td>25,000 XOF</td>
                </tr>
                <tr>
                    <td>Client de passage</td>
                    <td>29/09/2025</td>
                    <td>15,000 XOF</td>
                </tr>
            </table>
        </body>
        </html>';

        try {
            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('A4', 'portrait');
            
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="test-dashboard.pdf"'
            ]);
        } catch (\Exception $e) {
            return response('Erreur Dashboard PDF: ' . $e->getMessage(), 500);
        }
    }

    public function testStockPdf()
    {
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Rapport de Stock</title>
            <style>
                body { font-family: DejaVu Sans, sans-serif; margin: 20px; font-size: 12px; }
                h1 { color: #333; font-size: 24px; text-align: center; }
                .summary { background: #f0f0f0; padding: 15px; margin: 20px 0; border-radius: 5px; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; font-weight: bold; }
                .low-stock { background-color: #ffe0d3; }
            </style>
        </head>
        <body>
            <h1>Rapport de Stock</h1>
            <p style="text-align: center;">Date: ' . date('d/m/Y H:i') . '</p>
            
            <div class="summary">
                <p><strong>Valeur Totale du Stock (Prix d Achat):</strong> 500,000 XOF</p>
                <p><strong>Valeur Totale du Stock (Prix de Vente):</strong> 750,000 XOF</p>
            </div>
            
            <h3>Produits en Stock Bas</h3>
            <table>
                <tr>
                    <th>Nom du Produit</th>
                    <th>Stock Actuel</th>
                    <th>Alerte Minimale</th>
                </tr>
                <tr class="low-stock">
                    <td>Produit A</td>
                    <td>2</td>
                    <td>5</td>
                </tr>
                <tr class="low-stock">
                    <td>Produit B</td>
                    <td>1</td>
                    <td>3</td>
                </tr>
            </table>
            
            <h3>Inventaire Complet</h3>
            <table>
                <tr>
                    <th>Produit</th>
                    <th>Stock</th>
                    <th>Prix Achat</th>
                    <th>Prix Vente</th>
                </tr>
                <tr>
                    <td>Produit 1</td>
                    <td>50</td>
                    <td>1,000 XOF</td>
                    <td>1,500 XOF</td>
                </tr>
                <tr>
                    <td>Produit 2</td>
                    <td>25</td>
                    <td>2,000 XOF</td>
                    <td>3,000 XOF</td>
                </tr>
            </table>
        </body>
        </html>';

        try {
            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('A4', 'portrait');
            
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="test-stock-report.pdf"'
            ]);
        } catch (\Exception $e) {
            return response('Erreur Stock PDF: ' . $e->getMessage(), 500);
        }
    }

    public function testReportPdf($reportType)
    {
        // Test avec des données fictives selon le type de rapport
        switch ($reportType) {
            case 'daily-sales':
                $data = [
                    'date' => date('Y-m-d'),
                    'totalSalesAmount' => 150000,
                    'numberOfTransactions' => 8,
                    'sales' => collect([
                        (object)['customer' => (object)['name' => 'Client Test'], 'sale_date' => date('Y-m-d H:i:s'), 'total_amount' => 25000, 'payment_method' => 'especes'],
                        (object)['customer' => null, 'sale_date' => date('Y-m-d H:i:s'), 'total_amount' => 35000, 'payment_method' => 'mobile_money']
                    ])
                ];
                break;
            case 'credits-report':
                $data = [
                    'credits' => collect([
                        (object)['customer' => (object)['name' => 'Client Credit'], 'amount' => 50000, 'amount_paid' => 20000, 'status' => 'outstanding', 'due_date' => date('Y-m-d', strtotime('+30 days'))]
                    ]),
                    'totalOutstandingCredit' => 30000,
                    'totalPartiallyPaidCredit' => 15000,
                    'overallTotalCreditDebt' => 45000
                ];
                break;
            default:
                return response('Type de rapport non supporté pour le test', 400);
        }

        try {
            // Utiliser la même logique que ReportController
            $reportController = new ReportController();
            $html = $reportController->generatePdfHtml($reportType, $data);
            
            $pdf = Pdf::loadHTML($html);
            return $pdf->download('test-' . $reportType . '.pdf');
        } catch (\Exception $e) {
            return response('Erreur Test Report PDF: ' . $e->getMessage(), 500);
        }
    }
}