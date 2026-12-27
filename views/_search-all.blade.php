<form action="{{ route('laravel-log-viewer::logs.search-all') }}" method="GET" style="margin-bottom: 20px;">
    <label for="query">@lang('Search all logs')</label>
    <input id="query" name="query" type="search" class="form-control" value="{{ $query ?? '' }}" placeholder="@lang('Type here to search')">
</form>
