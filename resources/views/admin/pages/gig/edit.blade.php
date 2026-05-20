{{-- @extends('admin.main')
@section('content')
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-body">
                <!-- Basic Horizontal form layout section start -->
                <section id="basic-horizontal-layouts">
                    <form action="{{ route('updateGig') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Gig Update</h4>
                                    </div>
                                    <div class="card-body">
                                        <form class="form form-horizontal">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Gig
                                                                Title</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $gig->title }}" name="title"
                                                                aria-label="title" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">User
                                                                ID</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $gig->user_id }}" name="user_id"
                                                                aria-label="user_id" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Category
                                                                ID</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $gig->category_id }}" name="category_id"
                                                                aria-label="category_id" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Sub
                                                                Category ID</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $gig->subcategory_id }}" name="subcategory_id"
                                                                aria-label="subcategory_id" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label"
                                                                for="basic-icon-default-name">Tags</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="" name="tags"
                                                                aria-label="tags" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label"
                                                                for="basic-icon-default-descrption">Gig Description
                                                            </label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" value="{{ $gig->description }}"
                                                                name="description" class="form-control dt-descrption"
                                                                aria-label="Gig Description" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Gig
                                                                REquirements</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="" name="requirement"
                                                                aria-label="requirement" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Gig
                                                                Status</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $gig->status }}" name="status"
                                                                aria-label="status" />
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-9 offset-sm-3">
                                                    <input type="hidden" name="id" value="{{ $gig->id }}">

                                                    <button type="submit" class="btn btn-primary me-1">Submit</button>
                                                    <a href="{{ route('listgig') }}"
                                                        class="btn btn-outline-secondary">Cancel</a>
                                                </div>
                                            </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                </section>

            </div>
        </div>
    </div>
@endsection --}}
