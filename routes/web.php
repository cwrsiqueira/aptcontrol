<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas públicas
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Autenticação
|--------------------------------------------------------------------------
*/
// Sistema interno: sem auto-cadastro público. Usuários entram pelo painel de permissões.
Auth::routes(['register' => false]);

/*
|--------------------------------------------------------------------------
| Rotas protegidas (auth)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Home
    |--------------------------------------------------------------------------
    */
    Route::get('/home', 'HomeController@index')->name('home');

    // Consulta a disponibilidade por data no planejamento.
    Route::get('order_products/truck-availability', 'OrderProductController@truckAvailability')
        ->name('order_products.truck_availability');

    /*
    |--------------------------------------------------------------------------
    | CRUDs principais (resources)
    |--------------------------------------------------------------------------
    */
    Route::resource('orders', 'OrderController');
    Route::resource('order_products', 'OrderProductController');
    Route::resource('products', 'ProductController');
    Route::resource('clients', 'ClientController');
    Route::resource('permissions', 'PermissionController');
    Route::resource('users', 'UserController');
    Route::resource('categories', 'CategoryController');
    Route::resource('sellers', 'SellerController');
    Route::resource('permission-items', 'PermissionItemController');

    /*
    |--------------------------------------------------------------------------
    | Compras
    |--------------------------------------------------------------------------
    */
    // Controla as mudanças de etapa do pedido.
    Route::post('purchases/{purchaseOrder}/start-quotes', 'PurchaseOrderController@startQuotes')
        ->name('purchases.start_quotes');
    Route::post('purchases/{purchaseOrder}/submit-approval', 'PurchaseOrderController@submitApproval')
        ->name('purchases.submit_approval');
    Route::post('purchases/{purchaseOrder}/decision', 'PurchaseOrderController@decide')
        ->name('purchases.decision');
    Route::post('purchases/{purchaseOrder}/finalize', 'PurchaseOrderController@finalize')
        ->name('purchases.finalize');

    // Gerencia os orçamentos e seus arquivos privados.
    Route::post('purchases/{purchaseOrder}/quotes', 'PurchaseQuoteController@store')
        ->name('purchase_quotes.store');
    Route::put('purchases/{purchaseOrder}/quotes/{purchaseQuote}', 'PurchaseQuoteController@update')
        ->name('purchase_quotes.update');
    Route::delete('purchases/{purchaseOrder}/quotes/{purchaseQuote}', 'PurchaseQuoteController@destroy')
        ->name('purchase_quotes.destroy');
    Route::get('purchases/{purchaseOrder}/quotes/{purchaseQuote}/attachment', 'PurchaseQuoteController@attachment')
        ->name('purchase_quotes.attachment');

    Route::resource('purchases', 'PurchaseOrderController')
        ->parameters(['purchases' => 'purchaseOrder']);

    /*
    |--------------------------------------------------------------------------
    | Estoque por produto (nested)
    |--------------------------------------------------------------------------
    */
    Route::prefix('products/{product}')->group(function () {
        Route::get('stocks', 'ProductStockController@index')->name('products.stocks.index');
        Route::get('stocks/create', 'ProductStockController@create')->name('products.stocks.create');
        Route::post('stocks', 'ProductStockController@store')->name('products.stocks.store');

        Route::get('stocks/{stock}', 'ProductStockController@show')->name('products.stocks.show');
        Route::get('stocks/{stock}/edit', 'ProductStockController@edit')->name('products.stocks.edit');
        Route::put('stocks/{stock}', 'ProductStockController@update')->name('products.stocks.update');
        Route::delete('stocks/{stock}', 'ProductStockController@destroy')->name('products.stocks.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Logística
    |--------------------------------------------------------------------------
    */
    Route::get('logistica', 'LogisticaController@index')->name('logistica.index');
    Route::resource('trucks', 'TruckController');
    Route::resource('zones', 'ZoneController');

    /*
    |--------------------------------------------------------------------------
    | Relatórios
    |--------------------------------------------------------------------------
    */
    Route::get('reports', 'ReportController@index')->name('reports.index'); // HUB
    Route::get('reports/producao-pendente', 'ReportController@producaoPendente')->name('reports.producao_pendente');
    Route::get('reports/delivery', 'ReportController@deliveryForm')->name('reports.delivery_form'); // form antigo
    Route::get('report/delivery', 'ReportController@reportDelivery')->name('report_delivery'); // resultado antigo
    Route::get('reports/stock-audit', 'StockAuditController@index')->name('reports.stock_audit'); // auditoria

    /*
    |--------------------------------------------------------------------------
    | Relatórios (PDF)
    |--------------------------------------------------------------------------
    */
    Route::get('report/delivery/pdf', 'ReportPrintController@delivery')->name('report_delivery_pdf');
    Route::get('reports/producao-pendente/pdf', 'ReportPrintController@producaoPendentePdf')->name('reports.producao_pendente_pdf');
    Route::get('reports/stock-audit/pdf', 'ReportPrintController@stockAudit')->name('reports.stock_audit_pdf');

    /*
    |--------------------------------------------------------------------------
    | Logs
    |--------------------------------------------------------------------------
    */
    Route::get('logs', 'LogController@index')->name('logs.index');
    Route::get('log', 'LogController@index')->name('logs'); // alias antigo

    Route::get('backups', 'BackupController@index')->name('backups.index');
    Route::post('backups', 'BackupController@store')->name('backups.store');
    Route::get('backups/{backup}/download', 'BackupController@download')
        ->where('backup', 'backup-\d{4}-\d{2}-\d{2}_\d{6}-(automatico|manual)\.zip')
        ->name('backups.download');
    Route::post('backups/{backup}/restore', 'BackupController@restore')
        ->where('backup', 'backup-\d{4}-\d{2}-\d{2}_\d{6}-(automatico|manual)\.zip')
        ->name('backups.restore');

    /*
    |--------------------------------------------------------------------------
    | Rotas já existentes (mantidas)
    |--------------------------------------------------------------------------
    */
    Route::get('orders_client', 'OrderController@orders_client')->name('orders_client');
    Route::post('add_line', 'OrderController@add_line')->name('add_line');
    Route::post('edit_line', 'OrderController@edit_line')->name('edit_line');
    Route::delete('order/order_product/{order_product}/destroy', 'OrderController@order_product_destroy')
        ->name('orders.order_product_destroy');

    Route::get('products/cc_products/{id}', 'ProductController@cc_product')->name('cc_product');
    Route::get('clients/cc_clients/{id}', 'ClientController@cc_client')->name('cc_client');
    Route::get('orders/cc_orders/{id}', 'OrderController@cc_order')->name('cc_order');
    Route::get('sellers/cc_sellers/{id}', 'SellerController@cc_seller')->name('cc_seller');

    Route::post('cc/toggle-carga', 'ProductController@toggleCarga')->name('cc.toggle_carga');
    Route::post('cc/add-to-load', 'ProductController@addToLoad')->name('cc.add_to_load');
    Route::get(
        'cc/carga/zona/{zona}/pdf',
        'ProductController@cargaZonaPdf'
    )->name('cc.carga_zona_pdf');
    Route::get(
        'cc/carga/load/{load}/pdf',
        'ProductController@cargaLoadPdf'
    )->name('cc.carga_load_pdf');
    Route::post(
        'cc/carga/zona/{zona}/limpar',
        'ProductController@limparCargaZona'
    )->name('cc.carga_zona_limpar');
    Route::post(
        'cc/carga/load/{load}/limpar',
        'ProductController@limparCargaLoad'
    )->name('cc.carga_load_limpar');
    Route::post(
        'cc/carga/load/{load}/remover/{order_product}',
        'ProductController@removeFromLoad'
    )->name('cc.carga_load_remover');

    Route::get('orders/{order}/update-status', 'OrderController@updateStatus')->name('order.update_status');

    Route::get('order_products/{order_product}/delivery', 'OrderProductController@delivery')->name('order_products.delivery');
    Route::post('order_products/{order_product}/delivered', 'OrderProductController@delivered')->name('order_products.delivered');

    Route::get('products/day_delivery_recalc/{id}', 'ProductController@day_delivery_recalc')->name('day_delivery_recalc');

    /*
    |--------------------------------------------------------------------------
    | AJAXCONTROLLERS (mantidos como estão)
    |--------------------------------------------------------------------------
    */
    Route::get('edit_complete_order', 'AjaxController@edit_complete_order')->name('edit_complete_order');
    Route::get('day_delivery_calc', 'AjaxController@day_delivery_calc')->name('day_delivery_calc');
    Route::get('search', 'AjaxController@search')->name('search');
    Route::get('search_order_number', 'AjaxController@search_order_number')->name('search_order_number');
    Route::get('register_delivery', 'AjaxController@register_delivery')->name('register_delivery');
    Route::get('register_cancel', 'AjaxController@register_cancel')->name('register_cancel');
    Route::get('saldo_produto', 'AjaxController@saldo_produto')->name('saldo_produto');
    Route::get('update_admin', 'AjaxController@update_admin')->name('update_admin');
    Route::get('del_line', 'AjaxController@del_line')->name('del_line');
    Route::get('add_order', 'AjaxController@add_order')->name('add_order');
    Route::get('add_order_products', 'AjaxController@add_order_products')->name('add_order_products');
    Route::get('order_change_status', 'AjaxController@order_change_status')->name('order_change_status');
    Route::get('del_dup_order', 'AjaxController@del_dup_order')->name('del_dup_order');
    Route::get('get_data_product', 'AjaxController@get_data_product')->name('get_data_product');
    Route::post('update-payment-status', 'AjaxController@update_payment_status')->name('update_payment_status');

    /*
    |--------------------------------------------------------------------------
    | Extras
    |--------------------------------------------------------------------------
    */
    Route::post('products/{order_product}/marcar-produto', 'ProductController@marcar_produto')->name('products.marcar_produto');
    Route::get('orders_conclude', 'OrderController@orders_conclude')->name('orders_conclude');

    /*
    |--------------------------------------------------------------------------
    | Impressão (Pedidos)
    |--------------------------------------------------------------------------
    */
    Route::get('orders/{order}/print', 'OrderPrintController@show')->name('orders.print');

});
