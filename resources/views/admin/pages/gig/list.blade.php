@extends('admin.main')

@section('content')
    <?php
    // dd($data);
    ?>
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-header row">
                <div class="content-header-left col-md-9 col-12 mb-2">
                    <div class="row breadcrumbs-top">
                        <div class="col-12">
                            <h2 class="content-header-title float-start mb-0">Gig</h2>
                            <div class="breadcrumb-wrapper">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="{{ '/' }}">Home</a></li>
                                    <li class="breadcrumb-item"><a href="#">Gig</a></li>
                                    <li class="breadcrumb-item active">List</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="content-body">
                <!-- Basic table -->
                <section>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <table id="myTable" class="display">
                                    <thead>
                                        <tr>
                                            <th>id</th>
                                            <th>Gig Title</th>
                                            <th>Status</th>
                                            <th>Category Name</th>
                                            <th>Sub category Name</th>
                                            <th>User Name</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($data as $gig)
                                            <tr>
                                                <td>{{ $gig->id }}</td>
                                                <td><a href="{{ route('viewGig', $gig['id']) }}"
                                                        style="cursor: pointer;">{{ $gig->title ?? '' }}</a></td>
                                                <td>
                                                    <form method="POST"
                                                        action="{{ route('updateStatus', ['id' => $gig->id]) }}">
                                                        @csrf
                                                        @method('POST')
                                                        <select name="status"
                                                            onchange="this.form.submit()"class="form-select
                                                                @if ($gig->status === 'publish') btn-outline-success @elseif ($gig->status === 'pending')btn-outline-warning @elseif ($gig->status === 'suspended') btn-outline-danger @endif">
                                                            <option value="publish"
                                                                class="text-success"{{ $gig->status === 'publish' ? ' selected' : '' }}>
                                                                Publish</option>
                                                            <option value="pending"
                                                                class="text-warning"{{ $gig->status === 'pending' ? ' selected' : '' }}>
                                                                Pending</option>
                                                            <option value="suspended"
                                                                class="text-danger"{{ $gig->status === 'suspended' ? ' selected' : '' }}>
                                                                Suspended</option>
                                                        </select>
                                                    </form>
                                                </td>
                                                <td>{{ $gig->category->name ?? '' }}</td>
                                                <td>{{ $gig->subcategory->name ?? '' }}</td>
                                                <td>{{ $gig->user->fname ?? '' }} {{ $gig->user->lname ?? '' }} </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <div class="sidenav-overlay"></div>
    <div class="drag-target"></div>
@endsection

@section('scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('#myTable').DataTable({});
        });
    </script>
@endsection
