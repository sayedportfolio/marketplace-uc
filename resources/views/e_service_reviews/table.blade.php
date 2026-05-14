@push('css_lib')
    @include('layouts.datatables_css')
@endpush

{!! $dataTable->table(['width' => '100%', 'class' => 'table table-striped table-bordered']) !!}

@push('scripts_lib')
    @include('layouts.datatables_js')
    {!! $dataTable->scripts() !!}
@endpush

@push('scripts')
    <script>
        $(function() {
            renderButtons('dataTableBuilder');

            // Read More / Show Less for long reviews
            $(document).on('click', '.read-more-link', function(e) {
                e.preventDefault();
                $(this).closest('td').find('.review-short').hide();
                $(this).closest('td').find('.review-full').show();
            });
            $(document).on('click', '.read-less-link', function(e) {
                e.preventDefault();
                $(this).closest('td').find('.review-full').hide();
                $(this).closest('td').find('.review-short').show();
            });
        });
    </script>
@endpush
