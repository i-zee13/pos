<style>
  .sidebar-height {
    max-height: 100vh;
    /* Ensure the sidebar uses the full height of the viewport */
    padding-top: 5px;
    padding-bottom: 5px;
    /* Do NOT overflow the whole sidebar — it clips the profile dropdown on mobile */
    overflow: visible;
  }

  /* Scroll only the nav links area, not the brand/avatar row */
  #sidebar #sidebarCollapse {
    max-height: calc(100vh - 110px);
    overflow-y: auto;
  }

  /* Custom scrollbar styles */
  #sidebar #sidebarCollapse::-webkit-scrollbar {
    width: 5px;
    /* Width of the scrollbar */
  }

  #sidebar #sidebarCollapse::-webkit-scrollbar-thumb {
    background: linear-gradient(0deg, #00216d 0%, #101010 100%);
    opacity: 0.75;
    border-radius: 4px;
  }

  #sidebar #sidebarCollapse::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(0deg, #00216d 0%, #101010 100%);
    /* Color when hovered */
  }

  #sidebar #sidebarCollapse::-webkit-scrollbar-track {
    background: white;
    /* Background color of the scrollbar track */
  }

  /* Mobile top avatar dropdown above page content */
  #sidebar .navbar-user {
    position: relative;
    z-index: 20050;
  }
  #sidebar .navbar-user .dropdown-menu {
    z-index: 20051 !important;
  }

  /* Sidebar navbar: brand fill + light font */
  #sidebar.navbar-light {
    background: #00216d !important;
    border-color: #00216d !important;
    color: #a1aee1 !important;
  }
  #sidebar.navbar-light .navbar-nav .nav-link,
  #sidebar.navbar-light .navbar-heading,
  #sidebar.navbar-light .navbar-text,
  #sidebar.navbar-light .navbar-toggler {
    color: #a1aee1 !important;
  }
  #sidebar.navbar-light .navbar-nav .nav-link:hover,
  #sidebar.navbar-light .navbar-nav .nav-link:focus,
  #sidebar.navbar-light .navbar-nav .nav-link.active,
  #sidebar.navbar-light .navbar-nav .show > .nav-link {
    color: #a1aee1 !important;
    background: rgba(0, 0, 0, 0.18) !important;
  }
</style>

<nav class="navbar navbar-vertical fixed-start navbar-expand-md navbar-light sidebar-height" id="sidebar">
  <div class="container-fluid">

    <!-- Toggler -->
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarCollapse" aria-controls="sidebarCollapse" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Brand -->
    <a class="navbar-brand" href="{{route('home')}}">
      <img src="/storage/{{$organization->logo_img}}" class="navbar-brand-img mx-auto" alt="storeeo" style="height: 75px;">
    </a>

    <!-- User (xs) -->
    <div class="navbar-user d-md-none">

      <!-- Dropdown -->
      <div class="dropdown">

        <!-- Toggle -->
        <a href="#" id="sidebarIcon" class="dropdown-toggle" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-haspopup="true" aria-expanded="false">
          <div class="avatar avatar-sm avatar-online">
            <img src="{{asset('assets/images/avatar-1.jpg')}}" class="avatar-img rounded-circle" alt="...">
          </div>
        </a>
        <!-- Menu -->
        <div class="dropdown-menu dropdown-menu-end" aria-labelledby="sidebarIcon">
          <a href="{{route('admin.profile')}}" class="dropdown-item">Profile</a>
          <a href="#" class="dropdown-item">Settings</a>
          <a href="{{route('admin.organization')}}" class="dropdown-item">Organization</a>
          <a href="{{ route('admin.profile') }}#system-accounts" class="dropdown-item {{ system_accounts_ready() ? 'text-muted' : '' }}">
            System Accounts{{ system_accounts_ready() ? ' ✓' : '' }}
          </a>
          <a href="/admin-sale-close" class="dropdown-item">Admin Close</a>
          <hr class="dropdown-divider">
          <a href="{{ route('logout') }}" class="dropdown-item"
             onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
            Logout
          </a>
        </div>
      </div>

    </div>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
      @csrf
    </form>

    <!-- Collapse -->
    <div class="collapse navbar-collapse" id="sidebarCollapse">
      <!-- Navigation -->
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link " href="{{route('home')}}">
            <i class="fa fa-home" aria-hidden="true"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link " href="{{route('dashboard')}}">
            <i class="fa fa-bar-chart" aria-hidden="true"></i> Analytics
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarSystemBackups" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarSystemBackups">
            <i class="fa fa-cloud" aria-hidden="true"></i> System Backups
          </a>
          <div class="collapse" id="sidebarSystemBackups">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{ route('backups.index') }}" class="nav-link">
                  <i class="fa fa-database" aria-hidden="true"></i> DB Backups
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('backups.logs') }}" class="nav-link">
                  <i class="fa fa-list-alt" aria-hidden="true"></i> Backup Logs
                </a>
              </li>
            </ul>
          </div>
        </li>
      </ul>
      <!-- Divider -->
      <hr class="navbar-divider my-3">

      <!-- Heading -->
      <h6 class="navbar-heading">
        Documentation
      </h6>
      <!-- Navigation -->

      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarclient" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarclient">
            <i class="fa fa-users" aria-hidden="true"></i> Clients
          </a>
          <div class="collapse" id="sidebarclient">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{route('vendors.index')}}" class="nav-link ">
                  <i class="fa fa-user" aria-hidden="true"></i>  Vendors
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('customer.index')}}" class="nav-link ">
                   <i class="fa fa-user" aria-hidden="true"></i> Customers
                </a>
              </li>
            </ul>
          </div>
        </li>
      </ul>

      <!-- <li class="nav-item">
        <a class="nav-link p-0 customer-class" href="{{route('customer.index')}}">
        <i class="fa fa-users mr-5" aria-hidden="true"></i> Customer
        </a>
      </li> -->


      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarproducts" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarproducts">
            <i class="fa fa-clipboard"></i> Products
          </a>
          <div class="collapse " id="sidebarproducts">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{route('company.index')}}" class="nav-link ">
                   <i class="fa fa-book" aria-hidden="true"></i> 
                  Companies
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('products')}}" class="nav-link ">
                   <i class="fa fa-codepen" aria-hidden="true"></i> 
                  Products
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('change-price')}}" class="nav-link ">
                   <i class="fa fa-refresh" aria-hidden="true"></i> 
                  Change Price
                </a>
              </li>
            </ul>
          </div>
        </li>
      </ul>
      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarStock" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarStock">
            <i class="fa fa-briefcase" aria-hidden="true"></i> Purchases
          </a>
          <div class="collapse " id="sidebarStock">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{route('stock-add')}}" class="nav-link add-new-purchase">
                   <i class="fa fa-shopping-cart" aria-hidden="true"></i> 
                  Add New
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('purchases')}}" class="nav-link ">
                   <i class="fa fa-shopping-bag" aria-hidden="true"></i> 
                  List
                </a>
              </li>
              <li class="nav-item">
                <a href="#sidebarPurchaseReturnDropDown" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarPurchaseReturnDropDown">
                   <i class="fa fa-minus-square" aria-hidden="true"></i> 
                  Returns
                </a>
                <div class="collapse" id="sidebarPurchaseReturnDropDown" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('purchase-return.create')}}" class="nav-link add-purchase-return">
                        Add New
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('purchase-return.index')}}" class="nav-link">
                        List
                      </a>
                    </li>
                  </ul>
                </div>

              </li>
            </ul>
          </div>
        </li>
      </ul>

      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarStockAllocation" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarStockAllocation">
            <i class="fa fa-building" aria-hidden="true"></i> Godowns
          </a>
          <div class="collapse" id="sidebarStockAllocation">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{ route('godowns.index') }}" class="nav-link ">
                  <i class="fa fa-building" aria-hidden="true"></i>
                  Godowns
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('stock-transfers') }}" class="nav-link ">
                  <i class="fa fa-random" aria-hidden="true"></i>
                  Transfers List
                </a>
              </li>
              <li class="nav-item">
                <a href="{{ route('stock-transfers.create') }}" class="nav-link ">
                  <i class="fa fa-plus" aria-hidden="true"></i>
                  Add Transfer
                </a>
              </li>
            </ul>
          </div>
        </li>
      </ul>

      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#salesStock" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="salesStock">
            <i class="fa fa-shopping-bag" aria-hidden="true"></i> Sales
          </a>
          <div class="collapse " id="salesStock">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{route('sale-add')}}" class="nav-link add-new-sale">
                   <i class="fa fa-shopping-cart" aria-hidden="true"></i> 
                  Add New
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('sales')}}" class="nav-link ">
                   <i class="fa fa-shopping-bag" aria-hidden="true"></i> 
                  Today List
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('all-sales-list')}}" class="nav-link ">
                  All List
                </a>
              </li>
              <li class="nav-item">
                <a href="#sidebarSaleReturnDropDown" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarSaleReturnDropDown">
                   <i class="fa fa-minus-square" aria-hidden="true"></i> 
                  Returns
                </a>
                <div class="collapse" id="sidebarSaleReturnDropDown" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('salereturn.create')}}" class="nav-link add-sale-return">
                     
                        Add New
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('salereturn.index')}}" class="nav-link ">
                       
                        List
                      </a>
                    </li>
                  </ul>
                </div>

              </li>
              <li class="nav-item">
                <a href="#sidebarProductReplacementDropDown" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarProductReplacementDropDown">
                   <i class="fa fa-repeat" aria-hidden="true"></i> 
                  Replacements
                </a>
                <div class="collapse" id="sidebarProductReplacementDropDown" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('ProductReplacement.create')}}" class="nav-link add-replacement">
                   <i class="fa fa-check-square" aria-hidden="true"></i> 
                        Add New
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('ProductReplacement.index')}}" class="nav-link ">
                   <i class="fa fa-check-square" aria-hidden="true"></i> 
                        List
                      </a>
                    </li>
                  </ul>
                </div>

              </li>
            </ul>
          </div>
        </li>


      </ul>
      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#transactions" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="transactions">
            <i class="fa fa-money" aria-hidden="true"></i> Transactions
          </a>
          <div class="collapse " id="transactions">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="#sidebarCustomerLedger" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarCustomerLedger">
                   <i class="fa fa-users" aria-hidden="true"></i> 
                  Customers
                </a>
                <div class="collapse" id="sidebarCustomerLedger" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('customer-ledger-jama')}}" class="nav-link " style="font-size:20px;">
                        جمع
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('customer-ledger-banam')}}" class="nav-link " style="font-size:20px;">
                        بنام
                      </a>
                    </li>
                  </ul>
                </div>
              </li>
              <li class="nav-item">
                <a href="#sidebarVendorLedger" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarVendorLedger">
                   <i class="fa fa-check-square" aria-hidden="true"></i> 
                  Vendors
                </a>
                <div class="collapse" id="sidebarVendorLedger" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('vendor-ledger-jama')}}" class="nav-link " style="font-size:20px;">
                        جمع
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('vendor-ledger-banam')}}" class="nav-link " style="font-size:20px;">
                        بنام
                      </a>
                    </li>
                  </ul>
                </div>
              </li>
              <li class="nav-item">
                <a href="{{route('ledger-purchi')}}" class="nav-link ">
                   <i class="fa fa-upload" aria-hidden="true"></i> 
                  Bulk Transactions
                </a>
              </li>

            </ul>
          </div>
        </li>

      </ul>
      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#reporting" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="reporting">
            <i class="fa fa-bar-chart" aria-hidden="true"></i> Reporting
          </a>
          <div class="collapse " id="reporting">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="#sidebarStockDropDown" class="nav-link collapsed" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarStockDropDown">
                   <i class="fa fa-map" aria-hidden="true"></i> 
                  Stock Report
                </a>
                <div class="collapse" id="sidebarStockDropDown" style="">
                  <ul class="nav nav-sm flex-column">
                    <li class="nav-item">
                      <a href="{{route('stock-reports')}}" class="nav-link ">
                   
                        Expiry Report
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="{{route('stock-value-report')}}" class="nav-link ">
                   
                        Value Report
                      </a>
                    </li>
                  </ul>
                </div>
              </li>

              <li class="nav-item">
                <a href="{{route('sale-reports')}}" class="nav-link ">
                   <i class="fa fa-slack" aria-hidden="true"></i> 
                  Sale
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('purchase-reports')}}" class="nav-link ">
                   <i class="fa fa-sliders" aria-hidden="true"></i> 
                  Purchase
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('profit-reports')}}" class="nav-link ">
                   <i class="fa fa-check-square" aria-hidden="true"></i> 
                  Profit
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('expense-report')}}" class="nav-link ">
                   <i class="fa fa-inbox" aria-hidden="true"></i> 
                  Expense
                </a>
              </li>
               <li class="nav-item">
                <a href="{{route('ledger')}}" class="nav-link ">
                   <i class="fa fa-pie-chart" aria-hidden="true"></i> 
                  Daily Ledger
                </a>
              </li>

            </ul>
          </div>
        </li>


      </ul>
      <ul class="navbar-nav ">
        <li class="nav-item">
          <a class="nav-link collapsed" href="#sidebarLedgers" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarLedgers">
            <i class="fa fa-clipboard"></i> Ledgers
          </a>
          <div class="collapse " id="sidebarLedgers">
            <ul class="nav nav-sm flex-column">
              <li class="nav-item">
                <a href="{{route('customer-reports')}}" class="nav-link ">
                   <i class="fa fa-user" aria-hidden="true"></i> 
                  Customers
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('vendor-reports')}}" class="nav-link ">
                   <i class="fa fa-check-square" aria-hidden="true"></i> 
                  Vendors
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('product-reports')}}" class="nav-link ">
                   <i class="fa fa-trello" aria-hidden="true"></i> 
                  Products
                </a>
              </li>
              <li class="nav-item">
                <a href="{{route('godown-ledger')}}" class="nav-link ">
                   <i class="fa fa-building" aria-hidden="true"></i>
                  Godowns
                </a>
              </li>
            </ul>
          </div>
        </li>
      </ul>
      <!-- Push content down -->
      <div class="mt-auto"></div>
      <!-- User (md) -->
      <div class="navbar-user d-none d-md-flex" id="sidebarUser">

        <!-- Icon -->
        <a class="navbar-user-link" data-bs-toggle="offcanvas" href="#" aria-controls="sidebarOffcanvasActivity">
          <span class="icon">
            <i class="fe fe-bell"></i>
          </span>
        </a>

        <!-- Dropup -->
        <div class="dropup">

          <!-- Toggle -->
          <a href="#" id="sidebarIconCopy" class="dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <div class="avatar avatar-sm avatar-online">
              <img src="{{asset('/assets/images/avatar-1.jpg')}}" class="avatar-img rounded-circle" alt="...">
            </div>
          </a>
          <!-- Menu -->
          <div class="dropdown-menu" aria-labelledby="sidebarIconCopy">
            <a href="{{route('admin.profile')}}" class="dropdown-item">Profile</a>
            <a href="#" class="dropdown-item">Settings</a>
            <a href="{{route('admin.organization')}}" class="dropdown-item">Organization</a>
            <a href="{{ route('admin.profile') }}#system-accounts" class="dropdown-item {{ system_accounts_ready() ? 'text-muted' : '' }}">
                System Accounts{{ system_accounts_ready() ? ' ✓' : '' }}
            </a>

            <a href="/admin-sale-close" class="dropdown-item">Admin Close</a>
            <hr class="dropdown-divider">
            <a class="dropdown-item" href="{{ route('logout') }}" onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
              {{ __('Logout') }}
            </a>

          </div>

        </div>

        <!-- Icon -->
        <a class="navbar-user-link" data-bs-toggle="offcanvas" href="#" aria-controls="sidebarOffcanvasSearch">
          <span class="icon">
            <i class="fe fe-search"></i>
          </span>
        </a>

      </div>

    </div> <!-- / .navbar-collapse -->

  </div>
</nav>