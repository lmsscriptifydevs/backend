@extends('admin.main')
@section('content')
    <div class="app-content content ">
        <div class="content-overlay"></div>
        <div class="header-navbar-shadow"></div>
        <div class="content-wrapper container-xxl p-0">
            <div class="content-header row">
            </div>
            <div class="content-body">
                <section class="app-user-view-account">
                    <div class="row">
                        <!-- User Sidebar -->
                        <div class="offset-2 col-8 order-1 order-md-0">
                            <!-- User Card -->
                            <div class="card text-center">
                                <h1>Gig Details</h1>
                            </div>
                            <div class="card">

                                <div class="card-body">
                                    <div class="user-avatar-section">
                                        <section id="component-swiper-autoplay">
                                            <div class="card">
                                                <div class="card-body">
                                                    <div class="swiper-autoplay swiper-container">
                                                        <div class="swiper-wrapper">
                                                            <div class="swiper-slide">
                                                                <img class="img-fluid"
                                                                    src="{{ isset($data->media['image1']) ? $data->media['image1'] : asset('uploads/gig/images/gig.jpg') }}"
                                                                    alt="Image 1" />
                                                            </div>
                                                            <div class="swiper-slide">
                                                                <img class="img-fluid"
                                                                    src="{{ isset($data->media['image2']) ? $data->media['image2'] : asset('uploads/gig/images/gig.jpg') }}"
                                                                    alt="Image 2" />
                                                            </div>
                                                            <div class="swiper-slide">
                                                                <img class="img-fluid"
                                                                    src="{{ isset($data->media['image3']) ? $data->media['image3'] : asset('uploads/gig/images/gig.jpg') }}"
                                                                    alt="Image 3" />
                                                            </div>
                                                            <div class="swiper-slide">
                                                                <video controls>
                                                                    <source src="{{ $data->media['video'] ?? '' }}"
                                                                        type="video/mp4">
                                                                    Your browser does not support the video tag.
                                                                </video>
                                                            </div>
                                                        </div>
                                                        <!-- Add Pagination -->
                                                        <div class="swiper-pagination"></div>
                                                        <!-- Add Arrows -->
                                                        <div class="swiper-button-next"></div>
                                                        <div class="swiper-button-prev"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </section>
                                        {{-- <img class="img-fluid rounded mt-3 mb-2"
                                                src="{{ $data->first()->media->image1 }}" height="110" width="110"
                                                alt="" />
                                                 --}}
                                    </div>
                                    <div class="user-info text-center">
                                        <h4> <span class="fw-bolder me-25">Gig Name : </span><span
                                                class="badge bg-light-secondary"> {{ $data['title'] }}</span></h4>
                                    </div>


                                    <h4 class="mt-2 fw-bolder border-bottom pb-50 mb-1">Details</h4>
                                    <div class="info-container">
                                        <ul class="list-unstyled">
                                            <li class="mb-75">
                                                <span class="fw-bolder me-25">Username:</span>
                                                <span>{{ $data->user->fname ?? '' }} {{ $data->user->lname ?? '' }}</span>
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder me-25">Category Name:</span>
                                                <span>{{ $data->category->name ?? '' }}</span>
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder me-25">Sub Category Name:</span>
                                                <span>{{ $data->subcategory->name ?? '' }}</span>
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder me-25">Status:</span>
                                                @if ($data['status'] === 'publish')
                                                    <span class="badge bg-light-success">{{ $data['status'] }}</span>
                                                @elseif ($data['status'] === 'pending')
                                                    <span class="badge bg-light-warning">{{ $data['status'] }}</span>
                                                @else
                                                    <span class="badge bg-light-danger">{{ $data['status'] }}</span>
                                                @endif
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder me-25">Role:</span>
                                                <span>{{ $data->user->role }}</span>
                                            </li>

                                            <li class="mb-75">
                                                <span class="fw-bolder  me-25">Requirments:</span>
                                                <span>
                                                    <?php if(isset($data->requirement) && !empty($data->requirement)):?>
                                                    @foreach ($data->requirement as $req)
                                                        {{ $req }} ,
                                                    @endforeach

                                                    <?php endif;?>
                                                </span>
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder  me-25">Tags:</span>
                                                <span>
                                                    <?php if(isset($data->requirement) && !empty($data->requirement)):?>
                                                    @foreach ($data->requirement as $req)
                                                        {{ $req }} ,
                                                    @endforeach

                                                    <?php endif;?>
                                                </span>
                                            </li>
                                            <li class="mb-75">
                                                <span class="fw-bolder  me-25">Description:</span>
                                                {!! $data['description'] !!}
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <!-- /User Card -->
                        </div>
                        <!--/ User Sidebar -->

                        <div class="content-wrapper container-xxl p-0">
                            <div class="content-header row">
                            </div>
                            <div class="content-body">
                                <section id="pricing-plan">
                                    <?php if(isset($packageArray) && !empty($packageArray)):?>
                                    <!-- pricing plan cards -->
                                    <div class="row pricing-card">
                                        <div class="mt-2 offset-1 col-10 text-center ">
                                            <div class="card">
                                                <h1>Gig Packages</h1>
                                            </div>
                                        </div>
                                        <div
                                            class="col-12 col-sm-offset-2 col-sm-10 col-md-12 col-lg-offset-2 col-lg-10 mx-auto">

                                            <div class="row">
                                                <!-- basic plan -->
                                                <div class="col-12 col-md-4">
                                                    <div class="card basic-pricing text-center">
                                                        <div class="card-body">
                                                            <img src="{{ asset('admin') }}/app-assets/images/illustration/Pot1.svg"
                                                                class="mb-2 mt-5" alt="svg img" />
                                                            <h3>Basic</h3>
                                                            {{-- <p class="card-text">A simple start for everyone</p> --}}

                                                            <div class="annual-plan">
                                                                {{-- <?php dd($data->package[0]->total); ?> --}}

                                                                <div class="plan-price mt-2">
                                                                    <sup
                                                                        class="font-medium-3 fw-bold text-primary">PKR</sup>
                                                                    <span
                                                                        class="pricing-basic-value font-large-1 fw-bolder text-primary">{{ $packageArray['basic']->total }}</span>
                                                                </div>
                                                            </div>
                                                            <ul class="mt-3 list-group list-group-circle text-start">

                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Source File :</span>
                                                                    {{ $packageArray['basic']->source_file == "yes" ? 'Yes' : 'No' }}
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Revision :</span>
                                                                    {{ $packageArray['basic']->ravision }}</li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Delivery Time :</span>
                                                                    {{ $packageArray['basic']->delivery_time }} <span
                                                                        class="font-medium-1 fw-bold text-primary">Days</span>
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Gig :</span>
                                                                    {{ $data['title'] }}</li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!--/ basic plan -->

                                                <!-- standard plan -->
                                                <div class="col-12 col-md-4">
                                                    <div class="card standard-pricing popular text-center">
                                                        <div class="card-body">
                                                            <img src="{{ asset('admin') }}/app-assets/images/illustration/Pot2.svg"
                                                                class="mb-1 mt-2" alt="svg img" />
                                                            <h3>Standard</h3>
                                                            <div class="annual-plan">

                                                                <div class="plan-price mt-2">
                                                                    <sup
                                                                        class="font-medium-3 fw-bold text-primary">PKR</sup>
                                                                    <span
                                                                        class="pricing-basic-value font-large-1 fw-bolder text-primary">{{ $packageArray['standard']->total }}</span>
                                                                </div>
                                                            </div>
                                                            <ul class="mt-3 list-group list-group-circle text-start">

                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Source File :</span>
                                                                    {{ $packageArray['standard']->source_file == "yes" ? 'Yes' : 'No' }}
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Revision :</span>
                                                                    {{ $packageArray['standard']->ravision }}</li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Delivery Time :</span>
                                                                    {{ $packageArray['standard']->delivery_time }} <span
                                                                        class="font-medium-1 fw-bold text-primary">Days</span>
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Gig :</span>
                                                                    {{ $data['title'] }}</li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!--/ standard plan -->

                                                <!-- enterprise plan -->
                                                <div class="col-12 col-md-4">
                                                    <div class="card enterprise-pricing text-center">
                                                        <div class="card-body">
                                                            <img src="{{ asset('admin') }}/app-assets/images/illustration/Pot3.svg"
                                                                class="mb-2" alt="svg img" />
                                                            <h3>Premium</h3>
                                                            <div class="annual-plan">
                                                                <div class="plan-price mt-2">
                                                                    <sup
                                                                        class="font-medium-3 fw-bold text-primary">PKR</sup>
                                                                    <span
                                                                        class="pricing-basic-value font-large-1 fw-bolder text-primary">{{ $packageArray['premium']->total }}</span>
                                                                </div>
                                                            </div>
                                                            <ul class="mt-3 list-group list-group-circle text-start">

                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Source File :</span>
                                                                    {{ $packageArray['premium']->source_file == "yes" ? 'Yes' : 'No' }}
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Revision :</span>
                                                                    {{ $packageArray['premium']->ravision }}</li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Delivery Time :</span>
                                                                    {{ $packageArray['premium']->delivery_time }} <span
                                                                        class="font-medium-1 fw-bold text-primary">Days</span>
                                                                </li>
                                                                <li class="list-group-item"><span
                                                                        class="fw-bolder  me-25">Gig :</span>
                                                                    {{ $data['title'] }}</li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!--/ enterprise plan -->
                                            </div>
                                        </div>
                                    </div>
                                    <!--/ pricing plan cards -->
                                    <?php endif;?>


                                    <!-- pricing faq -->
                                    <div class="pricing-faq">
                                        <div class="mt-2 offset-2 col-8 text-center ">
                                            <div class="card">
                                                <h1>FAQ's</h1>
                                            </div>
                                        </div>
                                        <div class="row my-2">
                                            <div class="col-offset-2 col-8 mx-auto">
                                                <!-- faq collapse -->
                                                <div class="accordion accordion-margin" id="accordionExample">
                                                    @foreach ($data->faq as $key => $fa)
                                                        <div class="card accordion-item">
                                                            {{-- <?php dd($data->faq); ?> --}}
                                                            <h2 class="accordion-header" id="headingOne">
                                                                <button class="accordion-button collapsed"
                                                                    data-bs-toggle="collapse" role="button"
                                                                    data-bs-target="#collapseOne{{ $key }}"
                                                                    aria-expanded="false"
                                                                    aria-controls="collapseOne{{ $key }}">

                                                                    {{ $fa->question }}
                                                                </button>
                                                            </h2>

                                                            <div id="collapseOne{{ $key }}"
                                                                class="accordion-collapse collapse"
                                                                aria-labelledby="headingOne"
                                                                data-bs-parent="#accordionExample">
                                                                <div class="accordion-body">
                                                                    {{ $fa->answer }}

                                                                </div>
                                                            </div>

                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!--/ pricing faq -->
                                </section>

                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
