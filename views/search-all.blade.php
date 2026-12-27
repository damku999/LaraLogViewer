@extends('laravel-log-viewer::'.config('laravel-log-viewer.theme').'._master')

<?php
/**
 * @var  string                                          $query
 * @var  bool                                            $limited
 * @var  Illuminate\Pagination\LengthAwarePaginator      $matches
 */
?>

@section('content')
    <h1 class="page-header">@lang('Search all logs')</h1>

    @include('laravel-log-viewer::_search-all')

    <p>
        @lang(':count results', ['count' => $matches->total()])
        @if ($limited)
            - @lang('Only the newest results are shown. Add more words to narrow the search.')
        @endif
    </p>

    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th scope="col">@lang('Date')</th>
                    <th scope="col">@lang('Time')</th>
                    <th scope="col">@lang('Level')</th>
                    <th scope="col">@lang('Header')</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($matches as $match)
                    <tr>
                        <td><a href="{{ route('laravel-log-viewer::logs.show', [$match['date']]) }}">{{ $match['date'] }}</a></td>
                        <td>{{ $match['entry']->datetime->format(\Webmonks\LaraLogViewer\Entities\Log::timeFormat($match['date'])) }}</td>
                        <td>{{ $match['entry']->level }}</td>
                        <td style="word-break: break-word;">{{ $match['entry']->header }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">@lang('No log entry contains all of these words.')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $matches->appends(compact('query'))->render() }}
@endsection
