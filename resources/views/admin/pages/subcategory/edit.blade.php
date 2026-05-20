@extends('admin.main')
@section('content')
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-body">
                <!-- Basic Horizontal form layout section start -->
                <section id="basic-horizontal-layouts" >
                    <form action="{{ route('updateSubCategory') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title">Sub Category Update</h4>
                                    </div>
                                    <div class="card-body">
                                        <form class="form form-horizontal">
                                            <div class="row">
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Category
                                                                ID</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{ $subcategory->category_id }}" name="category_id"
                                                                aria-label="Sub Category Name" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label" for="basic-icon-default-name">Sub Category
                                                                Name</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" class="form-control dt-name"
                                                                value="{{$subcategory->name }}" name="name"
                                                                aria-label="Sub Category Name" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label"
                                                                for="basic-icon-default-descrption">Sub Category Description
                                                            </label>
                                                        </div>
                                                        <div class="col-9">
                                                            <input type="text" value="{{$subcategory->description }}"
                                                                name="description" class="form-control dt-descrption"
                                                                aria-label="Sub Category Description" />
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <div class="mb-1 row">
                                                        <div class="col-3">
                                                            <label class="form-label"
                                                                for="basic-icon-default-image">Image</label>
                                                        </div>
                                                        <div class="col-9">
                                                            <img width="100px" height="100px"
                                                                src="{{$subcategory->image}}"
                                                                alt="img">

                                                            <input type="file" class="form-control dt-image" value="{{$subcategory->image}}"
                                                                name="image" />
                                                        </div>
                                                    </div>
                                                </div>
                                               
                                                <div class="col-9 offset-sm-3">
                                    <input type="hidden" name="id" value="{{$subcategory->id}}">

                                    <button type="submit" class="btn btn-primary me-1">Submit</button>
                                    <a href="{{ route('listSubCategory') }}" class="btn btn-outline-secondary">Cancel</a>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </section>


            </div>
        </div>
    </div>
@endsection
