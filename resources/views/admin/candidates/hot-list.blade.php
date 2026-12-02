@extends('layouts.admin')
@section('page_heading')
    {{ $roleName }}
@endsection

@section('top_buttion')
    <button type="button" class="btn addButton" id="copyHotNumbers" data-numbers="{{ $phones->implode(', ') }}">
        <i class="ri-file-copy-line"></i> Copy All Numbers ({{ $phones->count() }})
    </button>
@endsection

@section('content')
    <div class="col-12">
        <div class="card borderRadius">
            <div class="card-body p-0 px-3">
                <table class="table table-lg tableStyle mb-0 dataTable align-middle" id="dataTable" width="100%">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 50px;">S.N</th>
                            <th scope="col">Name</th>
                            <th scope="col">Phone</th>
                            <th>Skills</th>
                            <th>Position</th>
                            <th>Hot Listed On</th>
                            <th scope="col" style="text-align: right;">Call / Message / Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('js')
<script src="https://cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        initializeDataTable('#dataTable', "{{ route('admin.candidates.hot-list') }}",
            ['id', 'name', 'mobile_number', 'skills.name', 'position', 'hot_listed_at', 'action'], [], true);

        $('#copyHotNumbers').on('click', function () {
            const numbers = $(this).data('numbers');
            if (!numbers) {
                Swal.fire('No numbers', 'No hot listed candidate has a phone number.', 'info');
                return;
            }
            navigator.clipboard.writeText(numbers).then(() => {
                Swal.fire({ icon: 'success', title: 'Copied!', text: 'Phone numbers copied to clipboard', timer: 1500, showConfirmButton: false });
            });
        });
    });
</script>
@endpush
