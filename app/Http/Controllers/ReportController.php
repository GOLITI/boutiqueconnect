<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer; // N'oubliez pas d'importer le modèle Customer
use App\Models\Credit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
// use Symfony\Component\HttpFoundation\StreamedResponse; // Plus nécessaire pour le CSV

// Importer Dompdf
use Barryvdh\DomPDF\Facade\Pdf;


class ReportController extends Controller
{
    /**
     * Affiche la page d'accueil des rapports.
     */
    public function index()
    {
        return view('reports.index');
    }

    /**
     * Génère le rapport des ventes journalières.
     */
    public function dailySales(Request $request)
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $date = $request->input('date', Carbon::today()->toDateString()); // Date par défaut: aujourd'hui

        $sales = $user->sales()
                      ->whereDate('sale_date', $date)
                      ->with('saleItems.product', 'customer')
                      ->get();

        $totalSalesAmount = $sales->sum('total_amount');
        $numberOfTransactions = $sales->count();
        $salesByPaymentMethod = $sales->groupBy('payment_method')->map(function ($group) {
            return $group->sum('total_amount');
        });

        return view('reports.daily-sales', compact('sales', 'date', 'totalSalesAmount', 'numberOfTransactions', 'salesByPaymentMethod'));
    }

    /**
     * Génère le rapport des ventes hebdomadaires / mensuelles.
     */
    public function periodicSales(Request $request)
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Définir les dates par défaut si non fournies
        if (empty($startDate) || empty($endDate)) {
            $startDate = Carbon::now()->startOfWeek()->toDateString();
            $endDate = Carbon::now()->endOfWeek()->toDateString();
        }

        $sales = $user->sales()
                      ->whereBetween('sale_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                      ->with('saleItems.product', 'customer')
                      ->get();

        $totalSalesAmount = $sales->sum('total_amount');
        $numberOfTransactions = $sales->count();

        // Préparer les données de tendance des ventes avec les dates formatées et les comptages
        $salesTrendData = $sales->groupBy(function ($sale) {
            return Carbon::parse($sale->sale_date)->format('Y-m-d'); // Grouper par chaîne Y-m-d
        })->map(function ($group, $dateKey) {
            return [
                'date_formatted' => Carbon::parse($dateKey)->format('d/m/Y'), // Formater pour l'affichage
                'total_amount' => $group->sum('total_amount'),
                'number_of_sales' => $group->count(),
            ];
        })->sortBy(fn($item) => Carbon::createFromFormat('d/m/Y', $item['date_formatted']))->values(); // Trier par date et réinitialiser les clés

        return view('reports.periodic-sales', compact('sales', 'startDate', 'endDate', 'totalSalesAmount', 'numberOfTransactions', 'salesTrendData'));
    }

    /**
     * Génère le rapport des produits les plus vendus.
     */
    public function topSellingProducts(Request $request)
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $startDate = $request->input('start_date', Carbon::now()->subMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::today()->toDateString());

        $topProducts = $user->sales()
                            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                            ->join('products', 'sale_items.product_id', '=', 'products.id')
                            ->whereBetween('sales.sale_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                            ->select(
                                'products.name as product_name',
                                DB::raw('SUM(sale_items.quantity) as total_quantity_sold'),
                                DB::raw('SUM(sale_items.subtotal) as total_revenue')
                            )
                            ->groupBy('products.id', 'products.name')
                            ->orderByDesc('total_quantity_sold') // Ou orderByDesc('total_revenue')
                            ->limit(10) // Top 10 produits
                            ->get();

        return view('reports.top-selling-products', compact('topProducts', 'startDate', 'endDate'));
    }

    /**
     * Génère le rapport de stock.
     */
    public function stockReport()
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $products = $user->products()->orderBy('name')->get();

        $totalStockValuePurchase = $products->sum(function($product) {
            return $product->stock_quantity * $product->purchase_price;
        });
        $totalStockValueSale = $products->sum(function($product) {
            return $product->stock_quantity * $product->sale_price;
        });

        $lowStockProducts = $products->filter(function($product) {
            return $product->stock_quantity <= $product->min_stock_alert;
        });

        return view('reports.stock-report', compact('products', 'totalStockValuePurchase', 'totalStockValueSale', 'lowStockProducts'));
    }

    /**
     * Génère le rapport des crédits/dettes.
     */
    public function creditsReport(Request $request)
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $credits = $user->credits()->with('customer')->get();

        $totalOutstandingCredit = $credits->where('status', 'outstanding')->sum('amount');
        $totalPartiallyPaidCredit = $credits->where('status', 'partially_paid')->sum(function($credit) {
            return $credit->amount - $credit->amount_paid;
        });
        $totalOverdueCredit = $credits->where('status', 'overdue')->sum(function($credit) {
            return $credit->amount - $credit->amount_paid;
        });
        $totalCreditPaid = $credits->where('status', 'paid')->sum('amount');
        $overallTotalCreditDebt = $credits->sum(function($credit) {
            return $credit->amount - $credit->amount_paid;
        });


        // Crédits par statut
        $creditsByStatus = $credits->groupBy('status')->map(function ($group) {
            return $group->sum(function($credit) {
                return $credit->amount - $credit->amount_paid; // Solde restant pour chaque statut
            });
        });

        // Crédits par client (top 5 des clients les plus endettés)
        $topIndebtedCustomers = $user->customers()
                                     ->where('total_credit_debt', '>', 0)
                                     ->orderByDesc('total_credit_debt')
                                     ->limit(5)
                                     ->get();

        return view('reports.credits-report', compact(
            'credits',
            'totalOutstandingCredit',
            'totalPartiallyPaidCredit',
            'totalOverdueCredit',
            'totalCreditPaid',
            'overallTotalCreditDebt',
            'creditsByStatus',
            'topIndebtedCustomers'
        ));
    }

    /**
     * Exporte un rapport en PDF.
     * @param string $reportType Le type de rapport à exporter (e.g., 'daily-sales', 'stock-report', 'dashboard-summary')
     * @return \Illuminate\Http\Response
     */
    public function exportPdf(Request $request, $reportType)
    {
        /** @var App\Models\User $user */
        $user = Auth::user();
        $data = [];
        $viewName = '';
        $filename = $reportType . '-' . Carbon::now()->format('Y-m-d');

        switch ($reportType) {
            case 'daily-sales':
                $date = $request->input('date', Carbon::today()->toDateString());
                $sales = $user->sales()
                              ->whereDate('sale_date', $date)
                              ->with('saleItems.product', 'customer')
                              ->get();
                $totalSalesAmount = $sales->sum('total_amount');
                $numberOfTransactions = $sales->count();
                $salesByPaymentMethod = $sales->groupBy('payment_method')->map(function ($group) {
                    return $group->sum('total_amount');
                });
                $data = compact('sales', 'date', 'totalSalesAmount', 'numberOfTransactions', 'salesByPaymentMethod');
                $viewName = 'reports.pdfs.daily-sales-pdf';
                break;

            case 'periodic-sales':
                $startDate = $request->input('start_date', Carbon::now()->startOfWeek()->toDateString());
                $endDate = $request->input('end_date', Carbon::now()->endOfWeek()->toDateString());
                $sales = $user->sales()
                              ->whereBetween('sale_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                              ->with('saleItems.product', 'customer')
                              ->get();
                $totalSalesAmount = $sales->sum('total_amount');
                $numberOfTransactions = $sales->count();
                // Add salesTrendData for PDF as well
                $salesTrendData = $sales->groupBy(function ($sale) {
                    return Carbon::parse($sale->sale_date)->format('Y-m-d');
                })->map(function ($group, $dateKey) {
                    return [
                        'date_formatted' => Carbon::parse($dateKey)->format('d/m/Y'),
                        'total_amount' => $group->sum('total_amount'),
                        'number_of_sales' => $group->count(),
                    ];
                })->sortBy(fn($item) => Carbon::createFromFormat('d/m/Y', $item['date_formatted']))->values();
                $data = compact('sales', 'startDate', 'endDate', 'totalSalesAmount', 'numberOfTransactions', 'salesTrendData'); // Pass salesTrendData
                $viewName = 'reports.pdfs.periodic-sales-pdf';
                break;

            case 'top-selling-products':
                $startDate = $request->input('start_date', Carbon::now()->subMonth()->toDateString());
                $endDate = $request->input('end_date', Carbon::today()->toDateString());
                $topProducts = $user->sales()
                                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                                    ->whereBetween('sales.sale_date', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                                    ->select(
                                        'products.name as product_name',
                                        DB::raw('SUM(sale_items.quantity) as total_quantity_sold'),
                                        DB::raw('SUM(sale_items.subtotal) as total_revenue')
                                    )
                                    ->groupBy('products.id', 'products.name')
                                    ->orderByDesc('total_quantity_sold')
                                    ->limit(10)
                                    ->get();
                $data = compact('topProducts', 'startDate', 'endDate');
                $viewName = 'reports.pdfs.top-selling-products-pdf';
                break;

            case 'stock-report':
                $products = $user->products()->orderBy('name')->get();
                $totalStockValuePurchase = $products->sum(function($product) {
                    return $product->stock_quantity * $product->purchase_price;
                });
                $totalStockValueSale = $products->sum(function($product) {
                    return $product->stock_quantity * $product->sale_price;
                });
                $lowStockProducts = $products->filter(function($product) {
                    return $product->stock_quantity <= $product->min_stock_alert;
                });
                $data = compact('products', 'totalStockValuePurchase', 'totalStockValueSale', 'lowStockProducts');
                $viewName = 'reports.pdfs.stock-report-pdf';
                break;

            case 'credits-report':
                $credits = $user->credits()->with('customer')->get();
                $totalOutstandingCredit = $credits->where('status', 'outstanding')->sum('amount');
                $totalPartiallyPaidCredit = $credits->where('status', 'partially_paid')->sum(function($credit) {
                    return $credit->amount - $credit->amount_paid;
                });
                $totalOverdueCredit = $credits->where('status', 'overdue')->sum(function($credit) {
                    return $credit->amount - $credit->amount_paid;
                });
                $totalCreditPaid = $credits->where('status', 'paid')->sum('amount');
                $overallTotalCreditDebt = $credits->sum(function($credit) {
                    return $credit->amount - $credit->amount_paid;
                });
                $creditsByStatus = $credits->groupBy('status')->map(function ($group) {
                    return $group->sum(function($credit) {
                        return $credit->amount - $credit->amount_paid;
                    });
                });
                $topIndebtedCustomers = $user->customers()
                                             ->where('total_credit_debt', '>', 0)
                                             ->orderByDesc('total_credit_debt')
                                             ->limit(5)
                                             ->get();
                $data = compact(
                    'credits',
                    'totalOutstandingCredit',
                    'totalPartiallyPaidCredit',
                    'totalOverdueCredit',
                    'totalCreditPaid',
                    'overallTotalCreditDebt',
                    'creditsByStatus',
                    'topIndebtedCustomers'
                );
                $viewName = 'reports.pdfs.credits-report-pdf';
                break;

            case 'dashboard-summary': // Nouveau cas pour le rapport du tableau de bord
                // Collecte les mêmes données que DashboardController::index()
                $todaySalesAmount = Sale::where('user_id', $user->id)
                                        ->whereDate('sale_date', Carbon::today())
                                        ->sum('total_amount');
                $totalCustomers = Customer::where('user_id', $user->id)->count();
                $lowStockProductsCount = Product::where('user_id', $user->id)
                                                ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
                                                ->count();
                $recentSales = Sale::where('user_id', $user->id)
                                   ->with('customer')
                                   ->orderByDesc('sale_date')
                                   ->limit(5)
                                   ->get();
                $lowStockProductsList = Product::where('user_id', $user->id)
                                               ->whereColumn('stock_quantity', '<=', 'min_stock_alert')
                                               ->get();

                $data = compact(
                    'todaySalesAmount',
                    'totalCustomers',
                    'lowStockProductsCount',
                    'recentSales',
                    'lowStockProductsList'
                );
                $viewName = 'reports.pdfs.dashboard-summary-pdf'; // Nouvelle vue pour le PDF du tableau de bord
                break;

            default:
                abort(404, 'Type de rapport non trouvé.');
        }

        try {
            // Génération du HTML pur pour éviter les problèmes d'encodage des vues Blade
            $html = $this->generatePdfHtml($reportType, $data);
            
            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('A4', 'portrait');
            
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '.pdf"'
            ]);
            
        } catch (\Exception $e) {
            // Log détaillé de l'erreur
            \Log::error('Erreur génération PDF: ' . $e->getMessage(), [
                'reportType' => $reportType,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return redirect()->back()->with('error', 'Erreur lors de la génération du PDF: ' . $e->getMessage());
        }
    }

    /**
     * Génère le HTML pur pour les PDFs pour éviter les problèmes d'encodage des vues Blade
     */
    public function generatePdfHtml($reportType, $data)
    {
        $baseStyle = '
        <style>
            body { font-family: DejaVu Sans, sans-serif; margin: 20px; font-size: 12px; }
            h1 { color: #333; font-size: 24px; text-align: center; margin-bottom: 10px; }
            h2, h3 { color: #333; margin: 20px 0 10px 0; }
            .header { text-align: center; margin-bottom: 30px; }
            .summary { background: #f0f0f0; padding: 15px; margin: 20px 0; border-radius: 5px; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .low-stock { background-color: #ffe0d3; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
        </style>';

        switch ($reportType) {
            case 'stock-report':
                return $this->generateStockReportHtml($data, $baseStyle);
            case 'daily-sales':
                return $this->generateDailySalesHtml($data, $baseStyle);
            case 'credits-report':
                return $this->generateCreditsReportHtml($data, $baseStyle);
            case 'top-selling-products':
                return $this->generateTopProductsHtml($data, $baseStyle);
            case 'periodic-sales':
                return $this->generatePeriodicSalesHtml($data, $baseStyle);
            case 'dashboard-summary':
                return $this->generateDashboardSummaryHtml($data, $baseStyle);
            default:
                return '<html><body><h1>Type de rapport non reconnu</h1></body></html>';
        }
    }

    private function generateStockReportHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapport de Stock</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Rapport de Stock</h1><p>Date: ' . date('d/m/Y H:i') . '</p></div>';
        
        $html .= '<div class="summary">';
        $html .= '<p><strong>Valeur Totale du Stock (Prix d Achat):</strong> ' . number_format($data['totalStockValuePurchase'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Valeur Totale du Stock (Prix de Vente):</strong> ' . number_format($data['totalStockValueSale'], 0, ',', '.') . ' XOF</p>';
        $html .= '</div>';
        
        $html .= '<h3>Produits en Stock Bas</h3><table><tr><th>Nom du Produit</th><th>Stock Actuel</th><th>Alerte Minimale</th></tr>';
        foreach ($data['lowStockProducts'] as $product) {
            $html .= '<tr class="low-stock"><td>' . htmlspecialchars($product->name) . '</td><td>' . $product->stock_quantity . '</td><td>' . $product->min_stock_alert . '</td></tr>';
        }
        if ($data['lowStockProducts']->isEmpty()) {
            $html .= '<tr><td colspan="3" class="text-center">Aucun produit en stock bas.</td></tr>';
        }
        $html .= '</table>';
        
        $html .= '<h3>Inventaire Complet</h3><table><tr><th>Produit</th><th>Stock</th><th>Prix Achat</th><th>Prix Vente</th></tr>';
        foreach ($data['products'] as $product) {
            $html .= '<tr><td>' . htmlspecialchars($product->name) . '</td><td>' . $product->stock_quantity . '</td><td>' . number_format($product->purchase_price, 0, ',', '.') . ' XOF</td><td>' . number_format($product->sale_price, 0, ',', '.') . ' XOF</td></tr>';
        }
        $html .= '</table>';
        
        $html .= '</body></html>';
        return $html;
    }

    private function generateDashboardSummaryHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapport Dashboard</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Rapport du Tableau de Bord</h1><p>Genere le: ' . date('d/m/Y H:i') . '</p></div>';
        
        $html .= '<div class="summary">';
        $html .= '<p><strong>Ventes du Jour:</strong> ' . number_format($data['todaySalesAmount'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Clients Enregistres:</strong> ' . $data['totalCustomers'] . '</p>';
        $html .= '<p><strong>Produits Stock Bas:</strong> ' . $data['lowStockProductsCount'] . '</p>';
        $html .= '</div>';
        
        $html .= '<h3>Ventes Recentes</h3><table><tr><th>Client</th><th>Date</th><th>Montant</th><th>Statut</th></tr>';
        foreach ($data['recentSales'] as $sale) {
            $clientName = $sale->customer ? htmlspecialchars($sale->customer->name) : 'Client de passage';
            $statusText = $sale->status === 'completed' ? 'Paye' : ($sale->status === 'pending_credit' ? 'Credit' : 'Partiel');
            $html .= '<tr><td>' . $clientName . '</td><td>' . $sale->sale_date->format('d/m/Y') . '</td><td>' . number_format($sale->total_amount, 0, ',', '.') . ' XOF</td><td>' . $statusText . '</td></tr>';
        }
        if ($data['recentSales']->isEmpty()) {
            $html .= '<tr><td colspan="4" class="text-center">Aucune vente recente.</td></tr>';
        }
        $html .= '</table>';
        
        if ($data['lowStockProductsList']->isNotEmpty()) {
            $html .= '<h3>Alertes Stock Bas</h3><ul>';
            foreach ($data['lowStockProductsList'] as $product) {
                $html .= '<li>' . htmlspecialchars($product->name) . ' (' . $product->stock_quantity . ' restants)</li>';
            }
            $html .= '</ul>';
        }
        
        $html .= '</body></html>';
        return $html;
    }

    private function generateDailySalesHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapport Ventes Quotidiennes</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Rapport des Ventes Quotidiennes</h1><p>Date: ' . date('d/m/Y', strtotime($data['date'])) . '</p></div>';
        
        $html .= '<div class="summary">';
        $html .= '<p><strong>Montant Total des Ventes:</strong> ' . number_format($data['totalSalesAmount'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Nombre de Transactions:</strong> ' . $data['numberOfTransactions'] . '</p>';
        $html .= '</div>';
        
        if (!$data['sales']->isEmpty()) {
            $html .= '<h3>Details des Ventes</h3><table><tr><th>Client</th><th>Heure</th><th>Montant</th><th>Methode Paiement</th></tr>';
            foreach ($data['sales'] as $sale) {
                $clientName = $sale->customer ? htmlspecialchars($sale->customer->name) : 'Client de passage';
                $html .= '<tr><td>' . $clientName . '</td><td>' . date('H:i', strtotime($sale->sale_date)) . '</td><td>' . number_format($sale->total_amount, 0, ',', '.') . ' XOF</td><td>' . ucfirst($sale->payment_method) . '</td></tr>';
            }
            $html .= '</table>';
        } else {
            $html .= '<p class="text-center">Aucune vente pour cette date.</p>';
        }
        
        $html .= '</body></html>';
        return $html;
    }

    private function generatePeriodicSalesHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapport Ventes Periodiques</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Rapport des Ventes Periodiques</h1><p>Du ' . date('d/m/Y', strtotime($data['startDate'])) . ' au ' . date('d/m/Y', strtotime($data['endDate'])) . '</p></div>';
        
        $html .= '<div class="summary">';
        $html .= '<p><strong>Montant Total:</strong> ' . number_format($data['totalSalesAmount'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Nombre de Transactions:</strong> ' . $data['numberOfTransactions'] . '</p>';
        $html .= '</div>';
        
        if (isset($data['salesTrendData']) && !$data['salesTrendData']->isEmpty()) {
            $html .= '<h3>Tendance par Jour</h3><table><tr><th>Date</th><th>Montant</th><th>Nb Ventes</th></tr>';
            foreach ($data['salesTrendData'] as $trend) {
                $html .= '<tr><td>' . $trend['date_formatted'] . '</td><td>' . number_format($trend['total_amount'], 0, ',', '.') . ' XOF</td><td>' . $trend['number_of_sales'] . '</td></tr>';
            }
            $html .= '</table>';
        }
        
        $html .= '</body></html>';
        return $html;
    }

    private function generateTopProductsHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Top Produits Vendus</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Top Produits les Plus Vendus</h1><p>Du ' . date('d/m/Y', strtotime($data['startDate'])) . ' au ' . date('d/m/Y', strtotime($data['endDate'])) . '</p></div>';
        
        if (!$data['topProducts']->isEmpty()) {
            $html .= '<table><tr><th>Rang</th><th>Produit</th><th>Quantite Vendue</th><th>Chiffre d Affaires</th></tr>';
            $rank = 1;
            foreach ($data['topProducts'] as $product) {
                $html .= '<tr><td>' . $rank . '</td><td>' . htmlspecialchars($product->product_name) . '</td><td>' . $product->total_quantity_sold . '</td><td>' . number_format($product->total_revenue, 0, ',', '.') . ' XOF</td></tr>';
                $rank++;
            }
            $html .= '</table>';
        } else {
            $html .= '<p class="text-center">Aucune donnee de vente pour cette periode.</p>';
        }
        
        $html .= '</body></html>';
        return $html;
    }

    private function generateCreditsReportHtml($data, $baseStyle)
    {
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Rapport Credits</title>' . $baseStyle . '</head><body>';
        $html .= '<div class="header"><h1>Rapport des Credits</h1><p>Date: ' . date('d/m/Y H:i') . '</p></div>';
        
        $html .= '<div class="summary">';
        $html .= '<p><strong>Total Credits En Cours:</strong> ' . number_format($data['totalOutstandingCredit'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Total Partiellement Payes:</strong> ' . number_format($data['totalPartiallyPaidCredit'], 0, ',', '.') . ' XOF</p>';
        $html .= '<p><strong>Total Dette Globale:</strong> ' . number_format($data['overallTotalCreditDebt'], 0, ',', '.') . ' XOF</p>';
        $html .= '</div>';
        
        if (!$data['credits']->isEmpty()) {
            $html .= '<h3>Details des Credits</h3><table><tr><th>Client</th><th>Montant</th><th>Montant Paye</th><th>Solde</th><th>Statut</th><th>Date Echeance</th></tr>';
            foreach ($data['credits'] as $credit) {
                $clientName = $credit->customer ? htmlspecialchars($credit->customer->name) : 'Client inconnu';
                $balance = $credit->amount - $credit->amount_paid;
                $status = $credit->status === 'outstanding' ? 'En cours' : ($credit->status === 'paid' ? 'Paye' : 'Partiel');
                $html .= '<tr><td>' . $clientName . '</td><td>' . number_format($credit->amount, 0, ',', '.') . ' XOF</td><td>' . number_format($credit->amount_paid, 0, ',', '.') . ' XOF</td><td>' . number_format($balance, 0, ',', '.') . ' XOF</td><td>' . $status . '</td><td>' . date('d/m/Y', strtotime($credit->due_date)) . '</td></tr>';
            }
            $html .= '</table>';
        } else {
            $html .= '<p class="text-center">Aucun credit enregistre.</p>';
        }
        
        $html .= '</body></html>';
        return $html;
    }
}
