@extends('tablar::page')

@section('content')
@php
    $canFilterLicense = auth()->user()->hasRole('Super-Admin')
        || auth()->user()->hasRole('Pemilik Lisensi')
        || auth()->user()->hasRole('Akuntan');
@endphp

<style>
    .txn-page .section-icon {
        width: 2.25rem;
        height: 2.25rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: .5rem;
        background: rgba(32, 107, 196, .1);
        color: #206bc4;
        flex-shrink: 0;
    }
    .txn-page .select2-container--default .select2-selection--single {
        height: calc(1.4375rem + 1.125rem + 2px);
        border: 1px solid var(--tblr-border-color, #dadfe5);
        border-radius: var(--tblr-border-radius, 4px);
        display: flex;
        align-items: center;
    }
    .txn-page .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 1.4;
        padding-left: .75rem;
    }
    .txn-page .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 100%;
    }

    /* Tabel (desktop) */
    .txn-page #kasTable thead th {
        white-space: nowrap;
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        text-align: center;
    }
    .txn-page #kasTable .amount {
        text-align: right;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .txn-page .dataTables_wrapper .dataTables_length,
    .txn-page .dt-container .dt-length { padding: .75rem 1rem 0; }
    .txn-page .dataTables_wrapper .dataTables_info,
    .txn-page .dataTables_wrapper .dataTables_paginate,
    .txn-page .dt-container .dt-info,
    .txn-page .dt-container .dt-paging { padding: .75rem 1rem; }

    /* Kartu (mobile) */
    .txn-page .amount-chip {
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    @media (max-width: 575.98px) {
        .txn-page .card-body { padding: 1rem; }
        .page-header .page-title { font-size: 1.15rem; }
    }
</style>

<div class="txn-page">

    <!-- Page header -->
    <div class="page-header d-print-none mb-3">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="d-flex align-items-center gap-2">
                        <span class="section-icon"><i class="ti ti-arrows-exchange"></i></span>
                        <div>
                            <h2 class="page-title mb-0">Transaksi</h2>
                            <div class="text-muted small">Riwayat pemasukan dan pengeluaran</div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-auto ms-auto d-print-none">
                    <a href="{{ route('kas.export.excel', request()->all()) }}" class="btn btn-success w-100">
                        <i class="ti ti-file-export me-1"></i> Export Excel
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Page body -->
    <div class="page-body">
        <div class="container-xl">

            {{-- Filter --}}
            <div class="card mb-3">
                <div class="card-body">
                    <form action="{{ route('journals.report') }}" method="GET" class="row g-3 align-items-end">
                        @if ($canFilterLicense)
                            <div class="col-12 col-md-6 col-lg-3">
                                <label for="license_id" class="form-label">Lisensi</label>
                                <select name="license_id" id="license_id" class="form-select select2">
                                    <option value="">-- Semua Lisensi --</option>
                                    @foreach ($licenses as $license)
                                        <option value="{{ $license->id }}" {{ request('license_id') == $license->id ? 'selected' : '' }}>
                                            {{ $license->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-12 col-md-6 col-lg-3">
                            <label for="account_id" class="form-label">Akun</label>
                            <select name="account_id" id="account_id" class="form-select select2">
                                <option value="">-- Semua Akun --</option>
                                @foreach ($accounts as $account)
                                    <option value="{{ $account->id }}" {{ request('account_id') == $account->id ? 'selected' : '' }}>
                                        [{{ $account->account_code }}] {{ $account->account_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-3 col-lg-2">
                            <label for="start_date" class="form-label">Dari Tanggal</label>
                            <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                        </div>

                        <div class="col-6 col-md-3 col-lg-2">
                            <label for="end_date" class="form-label">Sampai Tanggal</label>
                            <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                        </div>

                        <div class="col-12 col-lg-{{ $canFilterLicense ? '2' : '5' }}">
                            <div class="d-grid gap-2 d-sm-flex">
                                <button type="submit" class="btn btn-primary flex-fill">
                                    <i class="ti ti-filter me-1"></i> Filter
                                </button>
                                <a href="{{ route('journals.report') }}" class="btn btn-outline-secondary flex-fill">Reset</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Ringkasan --}}
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-muted small text-uppercase">Total Debit (Pemasukan)</div>
                            <div class="h2 mb-0 text-success text-break" id="sumDebit">-</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-muted small text-uppercase">Total Kredit (Pengeluaran)</div>
                            <div class="h2 mb-0 text-danger text-break" id="sumKredit">-</div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="text-muted small text-uppercase">Saldo</div>
                            <div class="h2 mb-0 text-break" id="sumSaldo">-</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Pencarian --}}
            <div class="card mb-3">
                <div class="card-body py-3">
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                        <input type="text" id="searchInput" class="form-control" placeholder="Cari transaksi (deskripsi, akun, user, PIC)..." autocomplete="off">
                    </div>
                </div>
            </div>

            {{-- Tabel (tablet & desktop) --}}
            <div class="card d-none d-md-block">
                <div class="table-responsive">
                    <table id="kasTable" class="table table-vcenter card-table table-striped">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th class="desc-column">Deskripsi</th>
                                <th class="code-column">Kode Akun</th>
                                <th class="account-column">Akun</th>
                                <th class="user-column">User</th>
                                <th class="user-column">PIC</th>
                                <th>Debit (pemasukan)</th>
                                <th>Kredit (pengeluaran)</th>
                                <th>Saldo</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td></td>
                                <td class="text-end">TOTAL</td>
                                <td></td><td></td><td></td><td></td><td></td>
                                <td class="amount"></td>
                                <td class="amount"></td>
                                <td class="amount"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Kartu transaksi (mobile) --}}
            <div class="d-md-none">
                <div id="txn-list"></div>
                <div class="card d-none" id="txn-empty">
                    <div class="card-body text-center text-muted py-5">
                        <i class="ti ti-receipt-off fs-1 d-block mb-2"></i>
                        Tidak ada transaksi pada filter ini.
                    </div>
                </div>
                <div class="d-grid">
                    <button type="button" class="btn btn-outline-primary d-none" id="txn-more">Tampilkan lebih banyak</button>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function () {
    $('.select2').select2({ width: '100%' });

    // ===== Akun mengikuti lisensi (tidak berubah) =====
    const selectedAccount = @json(request('account_id'));

    function loadAccounts(licenseId, preselect) {
        const $account = $('#account_id');
        $account.html('<option value="">Memuat...</option>').prop('disabled', true).trigger('change.select2');

        if (!licenseId) {
            $account.html('<option value="">-- Semua Akun --</option>').prop('disabled', false).trigger('change.select2');
            return;
        }

        $.get('/get-accounts-by-license/' + licenseId, function (data) {
            let options = '<option value="">-- Semua Akun --</option>';
            data.forEach(function (account) {
                options += '<option value="' + account.id + '">[' + account.account_code + '] ' + account.account_name + '</option>';
            });
            $account.html(options).prop('disabled', false);
            if (preselect) $account.val(preselect);
            $account.trigger('change.select2');
        }).fail(function () {
            $account.html('<option value="">-- Semua Akun --</option>').prop('disabled', false).trigger('change.select2');
        });
    }

    $('#license_id').on('change', function () { loadAccounts($(this).val(), null); });
    if ($('#license_id').val()) loadAccounts($('#license_id').val(), selectedAccount);

    // ===== Helper =====
    const fmt = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const rp  = v => 'Rp ' + fmt.format(parseFloat(v) || 0);
    const num = v => parseFloat(v) || 0;
    const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
    const PAGE_SIZE = 10;

    // Filter diambil dari query string yang sudah di-submit, bukan dari isi form saat ini
    const filters = {
        license_id: @json(request('license_id')),
        account_id: @json(request('account_id')),
        start_date: @json(request('start_date')),
        end_date:   @json(request('end_date')),
    };

    // ===== DataTable =====
    const table = $('#kasTable').DataTable({
        scrollY: '500px',
        scrollX: true,
        scrollCollapse: true,
        fixedColumns: !isMobile ? { left: 2 } : false,
        processing: true,
        serverSide: true,
        ordering: false, // saldo berjalan hanya bermakna jika urut tanggal
        responsive: false,
        pageLength: isMobile ? PAGE_SIZE : 10,
        dom: 'lrtip',
        ajax: {
            url: "{{ route('journals.report') }}",
            data: d => Object.assign(d, filters),
        },
        columns: [
            { data: null, searchable: false, className: 'text-center',
              render: (d, t, r, meta) => meta.settings._iDisplayStart + meta.row + 1 },
            { data: 'transaction_date', searchable: false, className: 'text-nowrap' },
            { data: 'description', className: 'desc-column', render: d => d || '-' },
            { data: 'account_code', className: 'text-center' },
            { data: 'account_name', className: 'account-column' },
            { data: 'person_name', className: 'user-column', render: d => d || '-' },
            { data: 'pic', render: d => d || '<small class="fst-italic text-muted">dibuat oleh sistem</small>' },
            { data: 'debit', searchable: false, className: 'amount',
              render: d => `<span class="${num(d) > 0 ? 'text-success' : 'text-muted'}">${rp(d)}</span>` },
            { data: 'credit', searchable: false, className: 'amount',
              render: d => `<span class="${num(d) > 0 ? 'text-danger' : 'text-muted'}">${rp(d)}</span>` },
            { data: 'saldo', searchable: false, className: 'amount fw-medium',
              render: d => `<span class="${num(d) < 0 ? 'text-danger' : ''}">${rp(d)}</span>` },
            { data: 'keterangan', render: d => d || '-' },
        ],
        language: {
            processing: 'Memuat...',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
            infoEmpty: 'Tidak ada data',
            infoFiltered: '(difilter dari _MAX_ total data)',
            zeroRecords: 'Data tidak ditemukan',
            paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
        },
        drawCallback: function () { renderCards(this.api()); },
    });

    $(window).on('resize', () => table.columns.adjust().draw(false));

    // ===== Ringkasan + footer =====
    table.on('xhr', function (e, settings, json) {
        if (!json) return;

        // Kartu ringkasan
        $('#sumDebit').text(rp(json.total_debit));
        $('#sumKredit').text(rp(json.total_kredit));
        $('#sumSaldo').text(rp(json.total_saldo)).toggleClass('text-danger', json.total_saldo < 0);

        // Footer tabel
        $(table.column(7).footer()).text(rp(json.total_debit));
        $(table.column(8).footer()).text(rp(json.total_kredit));
        $(table.column(9).footer()).text(rp(json.total_saldo));
    });

    // ===== Kartu mobile (digambar dari data halaman aktif) =====
    function renderCards(api) {
        const rows = api.rows({ page: 'current' }).data().toArray();
        const info = api.page.info();

        const html = rows.map(r => `
            <div class="card mb-2">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div class="min-w-0">
                            <div class="fw-bold text-break">${r.description || '-'}</div>
                            <div class="text-muted small text-break">${r.account_code} &middot; ${r.account_name}</div>
                        </div>
                        <span class="text-muted small text-nowrap">${r.transaction_date}</span>
                    </div>
                    <div class="text-muted small mb-2">
                        <i class="ti ti-user me-1"></i>${r.person_name || '-'}
                        <span class="mx-1">&middot;</span> PIC: ${r.pic || 'sistem'}
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="text-muted small">Debit</div>
                            <div class="amount-chip small ${num(r.debit) > 0 ? 'text-success fw-bold' : 'text-muted'}">${rp(r.debit)}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Kredit</div>
                            <div class="amount-chip small ${num(r.credit) > 0 ? 'text-danger fw-bold' : 'text-muted'}">${rp(r.credit)}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">Saldo</div>
                            <div class="amount-chip small fw-bold ${num(r.saldo) < 0 ? 'text-danger' : ''}">${rp(r.saldo)}</div>
                        </div>
                    </div>
                    ${r.keterangan ? `<div class="text-muted small mt-2 text-break"><i class="ti ti-note me-1"></i>${r.keterangan}</div>` : ''}
                </div>
            </div>`).join('');

        $('#txn-list').html(html);
        $('#txn-empty').toggleClass('d-none', rows.length > 0);
        $('#txn-more').toggleClass('d-none', info.end >= info.recordsDisplay)
                      .prop('disabled', false).text('Tampilkan lebih banyak');
    }

    $('#txn-more').on('click', function () {
        $(this).prop('disabled', true).text('Memuat...');
        table.page.len(table.page.len() + PAGE_SIZE).draw(false);
    });

    // ===== Kotak cari (debounce supaya tidak request setiap ketikan) =====
    let searchTimer;
    $('#searchInput').on('input', function () {
        clearTimeout(searchTimer);
        const value = this.value;
        searchTimer = setTimeout(() => {
            if (isMobile) table.page.len(PAGE_SIZE);
            table.search(value).draw();
        }, 400);
    });
});
</script>
@endpush