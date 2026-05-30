<style>
img,
video,
iframe{
  max-width:100%;
  height:auto;
}

body{
  overflow-x:hidden;
}

.data-table,
.products-table,
.table-wrap{
  max-width:100%;
}

@media(max-width:1100px){
  .product-grid{
    grid-template-columns:repeat(3,minmax(0,1fr)) !important;
  }
  .related-grid{
    grid-template-columns:repeat(3,minmax(0,1fr)) !important;
  }
  .checkout-grid{
    grid-template-columns:minmax(0,1fr) 320px !important;
    gap:20px !important;
  }
}

@media(max-width:900px){
  .navbar{
    height:auto !important;
    min-height:0 !important;
    padding:12px 14px !important;
    flex-wrap:wrap;
    gap:10px !important;
  }
  .nav-search{
    order:3;
    width:100%;
    max-width:none !important;
    flex:1 0 100%;
  }
  .nav-right{
    margin-left:auto;
    flex-wrap:wrap;
    justify-content:flex-end;
    gap:6px !important;
  }
  .page-wrap,
  .content,
  .wrap,
  .breadcrumb-inner,
  .steps-inner{
    padding-left:14px !important;
    padding-right:14px !important;
  }
  .shop-layout{
    grid-template-columns:1fr !important;
    gap:14px !important;
  }
  .sidebar{
    position:static !important;
    top:auto !important;
  }
  .product-main,
  .cart-layout,
  .checkout-grid,
  .settings-grid,
  .layout,
  .grid{
    grid-template-columns:1fr !important;
    gap:18px !important;
  }
  .hero,
  .page-header,
  .toolbar,
  .section-head,
  .page-intro{
    flex-wrap:wrap;
  }
  .toolbar{
    align-items:flex-start !important;
  }
  .toolbar-left{
    min-width:0;
  }
}

@media(max-width:768px){
  .product-grid{
    grid-template-columns:repeat(2,minmax(0,1fr)) !important;
  }
  .related-grid{
    grid-template-columns:repeat(2,minmax(0,1fr)) !important;
  }
  .social-row,
  .frow,
  .form-grid,
  .toggle-grid{
    grid-template-columns:1fr !important;
  }
  .steps-inner{
    gap:10px !important;
    flex-wrap:wrap;
  }
  .step-line{
    display:none;
  }
  .summary-card,
  .summary-sticky{
    position:static !important;
    top:auto !important;
  }
  .product-main{
    margin-bottom:28px !important;
  }
  .cart-item{
    grid-template-columns:64px 1fr !important;
  }
  .order-header,
  .order-body{
    padding-left:14px !important;
    padding-right:14px !important;
  }
  .modal-box,
  .modal-box.add-modal-box,
  .success-card{
    width:min(94vw, 100%) !important;
    max-width:none !important;
  }
  .help-panel{
    width:min(300px,calc(100vw - 20px)) !important;
    max-height:min(72vh,520px) !important;
  }
}

@media(max-width:640px){
  .product-grid,
  .related-grid{
    grid-template-columns:1fr !important;
  }
  .hero h1,
  .heading h1,
  .page-title,
  .toolbar-title{
    line-height:1.15 !important;
  }
  .cat-item{
    padding:8px !important;
  }
  .cat-icon{
    width:34px !important;
    height:34px !important;
  }
  .product-card{
    padding:6px !important;
  }
  .product-body{
    padding:9px 4px 4px !important;
  }
  .order-meta{
    margin-left:0 !important;
    width:100%;
    justify-content:flex-start;
    flex-wrap:wrap;
  }
  .filters,
  .filters-bar{
    align-items:stretch !important;
  }
  .filters input,
  .filters select,
  .filters button,
  .clear-btn,
  .filter-search,
  .fsel,
  .btn-add-product{
    width:100% !important;
  }
  .data-table,
  .products-table{
    overflow-x:auto !important;
  }
}

@media(max-width:480px){
  .page-wrap,
  .content,
  .wrap,
  .breadcrumb-inner,
  .steps-inner{
    padding-left:12px !important;
    padding-right:12px !important;
  }
  .hero{
    padding:22px 12px !important;
  }
  .nav-btn,
  .btn-submit,
  .btn-shop,
  .btn-view,
  .btn-filter,
  .btn-main,
  .btn-save,
  .btn-add-product,
  .btn-checkout{
    width:100%;
    justify-content:center;
  }
  .nav-right{
    width:100%;
    justify-content:flex-start !important;
  }
  .cart-item{
    grid-template-columns:52px 1fr !important;
    gap:10px !important;
  }
  .item-img{
    width:52px !important;
    height:52px !important;
  }
  .topbar h5,
  .topbar-title{
    font-size:12.5px !important;
  }
  .help-fab{
    width:42px !important;
    height:42px !important;
  }
  .help-panel{
    left:10px !important;
    width:calc(100vw - 20px) !important;
  }
}
</style>
