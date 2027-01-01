{{-- Print or save the paid booklet of a loan: $booklet --}}
<a class="sd-btn{{ $booklet->printed_at ? ' light' : '' }}" href="{{ route('admin.booklets.pdf', ['booklet' => $booklet, 'format' => 'book']) }}" target="_blank" rel="noopener"><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('bkt_print_book') }}</a>
<a class="sd-btn light" href="{{ route('admin.booklets.pdf', ['booklet' => $booklet, 'format' => 'a5']) }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i>{{ __('bkt_print_a5') }}</a>
<a class="sd-btn light" href="{{ route('admin.booklets.pdf', ['booklet' => $booklet, 'format' => 'a5', 'save' => 1]) }}"><i class="fas fa-download" aria-hidden="true"></i>{{ __('bkt_download') }}</a>
