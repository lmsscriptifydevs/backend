<script src="{{ asset('admin') }}/app-assets/vendors/js/vendors.min.js"></script>
<!-- BEGIN Vendor JS-->

<!-- BEGIN: Page Vendor JS-->
<script src="{{ asset('admin') }}/app-assets/vendors/js/charts/apexcharts.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/extensions/toastr.min.js"></script>
<!-- END: Page Vendor JS-->

<!-- BEGIN: Theme JS-->
<script src="{{ asset('admin') }}/app-assets/js/core/app-menu.js"></script>
<script src="{{ asset('admin') }}/app-assets/js/core/app.js"></script>
<!-- END: Theme JS-->

<!-- BEGIN: Page JS-->
<script src="{{ asset('admin') }}/app-assets/js/scripts/pages/dashboard-ecommerce.js"></script>
<!-- END: Page JS-->

<!-- Data Tables -->


<!-- BEGIN: Page Vendor JS -->
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/jquery.dataTables.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/dataTables.bootstrap5.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/dataTables.responsive.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/responsive.bootstrap5.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/datatables.checkboxes.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/datatables.buttons.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/jszip.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/pdfmake.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/vfs_fonts.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/buttons.html5.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/buttons.print.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/dataTables.rowGroup.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/pickers/flatpickr/flatpickr.min.js"></script>
<!-- END: Page Vendor JS-->


<!-- BEGIN: Page JS-->
<script src="{{ asset('admin') }}/app-assets/js/scripts/tables/table-datatables-basic.js"></script>
<!-- END: Page JS-->

<!--Profile Page -->
<script src="{{ asset('admin') }}/app-assets/vendors/js/forms/select/select2.full.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/forms/cleave/cleave.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/forms/cleave/addons/cleave-phone.us.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/forms/validation/jquery.validate.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/extensions/moment.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/tables/datatable/responsive.bootstrap5.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/extensions/sweetalert2.all.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/vendors/js/extensions/polyfill.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/js/scripts/pages/modal-edit-user.js"></script>
<script src="{{ asset('admin') }}/app-assets/js/scripts/pages/app-user-view-account.js"></script>
<script src="{{ asset('admin') }}/app-assets/js/scripts/pages/app-user-view.js"></script>
<!--image swiper -->
<script src="{{ asset('admin') }}/app-assets/vendors/js/extensions/swiper.min.js"></script>
<script src="{{ asset('admin') }}/app-assets/js/scripts/extensions/ext-component-swiper.js"></script>

<script>
    $(window).on('load', function() {
        if (feather) {
            feather.replace({
                width: 14,
                height: 14
            });
        }
    })
</script>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.7.18/sweetalert2.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.7.18/sweetalert2.min.js"></script>
    <script>
        function deleteUser(id) {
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
                        url: "{{ route('deleteCategory', ['id' => ':id']) }}".replace(':id', id),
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
                            window.location.href = "{{ route('listCategory') }}";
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


