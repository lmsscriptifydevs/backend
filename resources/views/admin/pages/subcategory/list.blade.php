@extends('admin.main')
@section('content')
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-header row">
                <div class="content-header-left col-md-9 col-12 mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                            <h2 class="content-header-title float-start mb-0">Sub Category</h2>
                            <div class="breadcrumb-wrapper">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="{{ '/' }}">Home</a>
                                    </li>
                                    <li class="breadcrumb-item"><a href="#">Sub Category</a>
                                    </li>
                                    <li class="breadcrumb-item active">List
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <div class="content-body">

                <!-- Basic table -->
                <section id="basic-datatable">
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <table class="subcategory-datatable table">
                                    <thead>
                                        <tr>

                                            <th>id</th>
                                            <th>Category id</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Image</th>
                                            <th>Action</th>

                                        </tr>
                                    </thead>

                                    @foreach ($data as $item)
                                        <tr>

                                            <td>{{ $item['id'] }}</td>
                                            <td>{{ $item->category->name ?? ''}}</td>
                                            <td>{{ $item['name'] }}</td>
                                            <td>{{ $item['description'] }}</td>
                                            <td><img src="{{ $item['image'] }}" width="100px" height="100px"
                                                    alt=""> </td>
                                            <td>

                                                <a href="{{ route('editSubCategory', $item['id']) }}"><i
                                                        class="feather-icon-size"data-feather='edit'></i> </a>
                                                <a
                                                    onclick="event.preventDefault(); deleteSubCategory({{ $item->id }});">
                                                    <i class="feather-icon-size"data-feather='delete'></i>

                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach

                                </table>
                            </div>
                        </div>
                    </div>
                    <!-- Modal to add new record -->
                    <div class="modal modal-slide-in fade" id="modals-slide-in">
                        <div class="modal-dialog sidebar-sm">
                            <form action="{{ route('subCategory') }}" method="POST" enctype="multipart/form-data"
                                class=" modal-content pt-0">
                                @csrf
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close">×</button>
                                <div class="modal-header mb-1">
                                    <h5 class="modal-title" id="exampleModalLabel">New Record</h5>
                                </div>
                                <div class="modal-body flex-grow-1">
                                    {{-- <div class="mb-1">
                                        
                                        <label class="form-label" for="basic-icon-default-name">Category ID</label>
                                        <input type="text" required class="form-control dt-name" name="category_id"  aria-label="Category ID" value="{{ ('category_id') }}" />
                                        
                                    </div> --}}
                                    <div class="mb-1">
                                        <label class="form-label" for="basic-icon-default-name">Category ID</label>
                                        <select required class="form-control dt-name" name="category_id" aria-label="Category ID">
                                            <option value="" selected>Select Category</option>
                                            @foreach($categories as $category)
                                          
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    
                                    <div class="mb-1">
                                        <label class="form-label" for="basic-icon-default-name">Sub Category Name</label>
                                        <input type="text" required class="form-control dt-name" name="name"
                                            placeholder="Sub Category Name" aria-label="Sub Category Name" />
                                    </div>
                                    <div class="mb-1">
                                        <label class="form-label" for="basic-icon-default-descrption">Sub Category
                                            Description </label>
                                        <input type="text" name="description" class="form-control dt-descrption"
                                            placeholder="Sub Category Description" aria-label="Sub Category Description" />
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label" for="basic-icon-default-image">Image</label>
                                        <input type="file"  class="form-control dt-image" name="image" />
                                    </div>
                                    <button type="submit" class="btn btn-primary me-1">Submit</button>
                                    <button type="reset" class="btn btn-outline-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>
                <!--/ Basic table -->

            </div>
        </div>
    </div>
    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>

@section('scripts')
    <script>
        function deleteSubCategory(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'DELETE',
                        url: "{{ route('deleteSubCategory', ['id' => ':id']) }}".replace(':id', id),
                        data: {
                            '_token': $('meta[name="csrf-token"]').attr('content'),
                            'id': id
                        },
                        success: function(data) {
                            Swal.fire({
                                title: 'Deleted!',
                                text: 'The user has been deleted.',
                                icon: 'success',
                                timer: 2000,
                                timerProgressBar: true,
                            });
                            window.location.href = "{{ route('listSubCategory') }}";
                        },
                        error: function(data) {
                            Swal.fire({
                                title: 'Oops...',
                                text: 'Something went wrong!',
                                icon: 'error'
                            });
                        }
                    });
                }
            });
        }
    </script>
    <script>
        var dt_basic_table = $('.subcategory-datatable'),
            assetPath = '../../../app-assets/';
        if (dt_basic_table.length) {
            var dt_basic = dt_basic_table.DataTable({
                columns: [{
                        data: 'id'
                    }, // used for sorting so will hide this column
                    {
                        data: 'category_id'
                    },
                    {
                        data: 'name'
                    },
                    {
                        data: 'description'
                    },
                    {
                        data: 'image'
                    },
                    {
                        data: 'action'
                    }
                ],
                columnDefs: [
                    1, 2, 3, 4, 5, 6

                ],
                order: [
                    [0, 'asc']
                ],
                dom: '<"card-header border-bottom p-1"<"head-label"><"dt-action-buttons text-end"B>><"d-flex justify-content-between align-items-center mx-0 row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>t<"d-flex justify-content-between mx-0 row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                displayLength: 7,
                lengthMenu: [7, 10, 25, 50, 75, 100],
                buttons: [
                    // {
                    //     extend: 'collection',
                    //     className: 'btn btn-outline-secondary dropdown-toggle me-2',
                    //     text: feather.icons['share'].toSvg({
                    //         class: 'font-small-4 me-50'
                    //     }) + 'Export',
                    //     buttons: [{
                    //             extend: 'print',
                    //             text: feather.icons['printer'].toSvg({
                    //                 class: 'font-small-4 me-50'
                    //             }) + 'Print',
                    //             className: 'dropdown-item',
                    //             exportOptions: {
                    //                 columns: [1, 2, 3, 4, 5, 6]
                    //             }
                    //         },
                    //         {
                    //             extend: 'csv',
                    //             text: feather.icons['file-text'].toSvg({
                    //                 class: 'font-small-4 me-50'
                    //             }) + 'Csv',
                    //             className: 'dropdown-item',
                    //             exportOptions: {
                    //                 columns: [1, 2, 3, 4, 5, 6]
                    //             }
                    //         },
                    //         {
                    //             extend: 'excel',
                    //             text: feather.icons['file'].toSvg({
                    //                 class: 'font-small-4 me-50'
                    //             }) + 'Excel',
                    //             className: 'dropdown-item',
                    //             exportOptions: {
                    //                 columns: [1, 2, 3, 4, 5, 6]
                    //             }
                    //         },
                    //         {
                    //             extend: 'pdf',
                    //             text: feather.icons['clipboard'].toSvg({
                    //                 class: 'font-small-4 me-50'
                    //             }) + 'Pdf',
                    //             className: 'dropdown-item',
                    //             exportOptions: {
                    //                 columns: [1, 2, 3, 4, 5, 6]
                    //             }
                    //         },
                    //         {
                    //             extend: 'copy',
                    //             text: feather.icons['copy'].toSvg({
                    //                 class: 'font-small-4 me-50'
                    //             }) + 'Copy',
                    //             className: 'dropdown-item',
                    //             exportOptions: {
                    //                 columns: [1, 2, 3, 4, 5, 6]
                    //             }
                    //         }
                    //     ],
                    //     init: function(api, node, config) {
                    //         $(node).removeClass('btn-secondary');
                    //         $(node).parent().removeClass('btn-group');
                    //         setTimeout(function() {
                    //             $(node).closest('.dt-buttons').removeClass('btn-group').addClass(
                    //                 'd-inline-flex');
                    //         }, 50);
                    //     }
                    // },
                    {
                        text: feather.icons['plus'].toSvg({
                            class: 'me-50 font-small-4'
                        }) + 'Add New Record',
                        className: 'create-new btn btn-primary',
                        attr: {
                            'data-bs-toggle': 'modal',
                            'data-bs-target': '#modals-slide-in'
                        },
                        init: function(api, node, config) {
                            $(node).removeClass('btn-secondary');
                        }
                    }
                ],
                responsive: true,
                language: {
                    paginate: {
                        // remove previous & next text from pagination
                        previous: '&nbsp;',
                        next: '&nbsp;'
                    }
                }
            });
            $('div.head-label').html('<h6 class="mb-0">Sub Category List</h6>');
        }
    </script>
@endsection
@endsection
