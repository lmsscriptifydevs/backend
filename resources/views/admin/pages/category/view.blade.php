@extends('admin.main')
@section('content')
<!-- BEGIN: Content-->
<div class="app-content content ">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper container-xxl p-0">
        <div class="content-header row">
        </div>
        <div class="content-body ">
            <section class="app-user-view-account">
                <div class="row">
                    <!-- User Sidebar -->
                    <div class="col-8 order-1 order-md-0">
                        <!-- User Card -->
                        <div class="card">
                          
                            <div class="card-body">
                                <div class="user-avatar-section">
                                    <div class="d-flex align-items-center flex-column">
                                        <img class="img-fluid rounded mt-3 mb-2"
                                        src="{{$data['image']}}"
                                            height="110" width="110" alt="" />
                                        <div class="d-flex user-info text-center">
                                            <span class="fw-bolder me-25">Category Name : </span>
                                            <h4>{{$data['name']}}</h4>
                                            {{-- <span class="badge bg-light-secondary">Author</span> --}}
                                        </div>
                                    </div>
                                </div>
                                {{-- <div class="d-flex justify-content-around my-2 pt-75">
                                    <div class="d-flex align-items-start me-2">
                                        <span class="badge bg-light-primary p-75 rounded">
                                            <i data-feather="check" class="font-medium-2"></i>
                                        </span>
                                        <div class="ms-75">
                                            <h4 class="mb-0">1.23k</h4>
                                            <small>Tasks Done</small>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-start">
                                        <span class="badge bg-light-primary p-75 rounded">
                                            <i data-feather="briefcase" class="font-medium-2"></i>
                                        </span>
                                        <div class="ms-75">
                                            <h4 class="mb-0">568</h4>
                                            <small>Projects Done</small>
                                        </div>
                                    </div>
                                </div> --}}
                                <h4 class="fw-bolder border-bottom pb-50 mb-1">Details</h4>
                                <div class="info-container">
                                    <ul class="list-unstyled">
                                        <li class="mb-75">
                                         
                                            <span class="fw-bolder me-25">Description :</span>
                                            <span>{{$data['description']}}</span>
                                        </li>
                                        <li class="mb-75">
                                            <span class="fw-bolder me-25">Category ID :</span>
                                            <span>{{ $data['id'] }}</span>
                                        </li>
                                      
                                    </ul>
                                    <div class="d-flex justify-content-center pt-2">
                                        <a href="{{ route('listCategory') }}" class="btn btn-primary me-1" 
                                          >
                                            Back
                                        </a>
                                        {{-- <a href="javascript:;" class="btn btn-outline-danger suspend-user">Suspended</a> --}}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- /User Card -->
                    </div>
                    <!--/ User Sidebar -->

                   
                </div>
            </section>
        </div>
    </div>
</div>
<!-- END: Content-->
@endsection