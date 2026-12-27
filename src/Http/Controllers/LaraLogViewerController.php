<?php

declare (strict_types = 1);

namespace Webmonks\LaraLogViewer\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Webmonks\LaraLogViewer\Contracts\LaraLogViewer as LaraLogViewerContract;
use Webmonks\LaraLogViewer\Entities\LogEntry;
use Webmonks\LaraLogViewer\Entities\LogEntryCollection;
use Webmonks\LaraLogViewer\Exceptions\LogNotFoundException;
use Webmonks\LaraLogViewer\Tables\StatsTable;

/**
 * Class     LaraLogViewerController
 *
 * @author   Darshan Baraiya <webmonks.in@gmail.com>
 */
class LaraLogViewerController extends Controller
{
    /* -----------------------------------------------------------------
    |  Properties
    | -----------------------------------------------------------------
     */

    /**
     * The log viewer instance
     *
     * @var \Webmonks\LaraLogViewer\Contracts\LaraLogViewer
     */
    protected $logViewer;

    /** Stop here, so that a common word cannot fill the memory. */
    const MAX_SEARCH_RESULTS = 500;

    /** @var int */
    protected $perPage = 30;

    /** @var string */
    protected $showRoute = 'laravel-log-viewer::logs.show';

    /* -----------------------------------------------------------------
    |  Constructor
    | -----------------------------------------------------------------
     */

    /**
     * LaraLogViewerController constructor.
     *
     * @param  \Webmonks\LaraLogViewer\Contracts\LaraLogViewer  $logViewer
     */
    public function __construct(LaraLogViewerContract $logViewer)
    {
        $this->logViewer = $logViewer;
        $this->perPage = config('laravel-log-viewer.per-page', $this->perPage);
    }

    /* -----------------------------------------------------------------
    |  Main Methods
    | -----------------------------------------------------------------
     */

    /**
     * Show the dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $stats = $this->logViewer->statsTable();
        $chartData = $this->prepareChartData($stats);
        $percents = $this->calcPercentages($stats->footer(), $stats->header());

        return $this->view('dashboard', compact('chartData', 'percents'));
    }

    /**
     * List all logs.
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\View\View
     */
    public function listLogs(Request $request)
    {
        $stats = $this->logViewer->statsTable();
        $headers = $stats->header();
        $rows = $this->paginate($stats->rows(), $request);

        return $this->view('logs', compact('headers', 'rows'));
    }

    /**
     * Show the log.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string                    $date
     *
     * @return \Illuminate\View\View
     */
    public function show(Request $request, $date)
    {
        $level = 'all';
        $log = $this->getLogOrFail($date);
        $query = $request->get('query');
        $levels = $this->logViewer->levelsNames();
        $entries = $log->entries($level)->paginate($this->perPage);

        return $this->view('show', compact('level', 'log', 'query', 'levels', 'entries'));
    }

    /**
     * Filter the log entries by level.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string                    $date
     * @param  string                    $level
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function showByLevel(Request $request, $date, $level)
    {
        if ($level === 'all') {
            return redirect()->route($this->showRoute, [$date]);
        }

        $log = $this->getLogOrFail($date);
        $query = $request->get('query');
        $levels = $this->logViewer->levelsNames();
        $entries = $this->logViewer->entries($date, $level)->paginate($this->perPage);

        return $this->view('show', compact('level', 'log', 'query', 'levels', 'entries'));
    }

    /**
     * Show the log with the search query.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  string                    $date
     * @param  string                    $level
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function search(Request $request, $date, $level = 'all')
    {
        $query = $request->get('query');

        if (is_null($query)) {
            return redirect()->route($this->showRoute, [$date]);
        }

        $log = $this->getLogOrFail($date);
        $levels = $this->logViewer->levelsNames();
        $needles = array_map(function ($needle) {
            return Str::lower($needle);
        }, array_filter(explode(' ', $query)));
        $entries = $log->entries($level)
            ->unless(empty($needles), function (LogEntryCollection $entries) use ($needles) {
                return $entries->filter(function (LogEntry $entry) use ($needles) {
                    return Str::containsAll(Str::lower($entry->header), $needles);
                });
            })
            ->paginate($this->perPage);

        return $this->view('show', compact('level', 'log', 'query', 'levels', 'entries'));
    }

    /**
     * Search the message and stack trace of every log file, newest day first.
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function searchAll(Request $request)
    {
        $query = trim((string) $request->input('query'));

        if ($query === '') {
            return redirect()->route('laravel-log-viewer::logs.list');
        }

        $words = preg_split('/\s+/', Str::lower($query));
        $matches = [];

        foreach ($this->logViewer->dates() as $date) {
            foreach ($this->logViewer->entries($date) as $entry) {
                if (Str::containsAll(Str::lower($entry->header."\n".$entry->stack), $words)) {
                    $matches[] = compact('date', 'entry');
                }

                if (count($matches) > static::MAX_SEARCH_RESULTS) {
                    break 2;
                }
            }
        }

        $limited = count($matches) > static::MAX_SEARCH_RESULTS;
        $matches = $this->paginate(array_slice($matches, 0, static::MAX_SEARCH_RESULTS), $request);

        return view('laravel-log-viewer::search-all', compact('query', 'matches', 'limited'));
    }

    /**
     * Download the log
     *
     * @param  string  $date
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function download($date)
    {
        abort_unless(config('laravel-log-viewer.allow.download', true), 403);

        return $this->logViewer->download($date);
    }

    /**
     * Delete a log.
     *
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete(Request $request)
    {
        abort_unless(config('laravel-log-viewer.allow.delete', true), 403);
        abort_unless($request->ajax(), 405, 'Method Not Allowed');

        $date = $request->input('date');

        return response()->json([
            'result' => $this->logViewer->delete($date) ? 'success' : 'error',
        ]);
    }

    /* -----------------------------------------------------------------
    |  Other Methods
    | -----------------------------------------------------------------
     */

    /**
     * Get the evaluated view contents for the given view.
     *
     * @param  string  $view
     * @param  array   $data
     * @param  array   $mergeData
     *
     * @return \Illuminate\View\View
     */
    protected function view($view, $data = [], $mergeData = [])
    {
        $theme = config('laravel-log-viewer.theme');

        return view()->make("laravel-log-viewer::{$theme}.{$view}", $data, $mergeData);
    }

    /**
     * Paginate logs.
     *
     * @param  array                     $data
     * @param  \Illuminate\Http\Request  $request
     *
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    protected function paginate(array $data, Request $request)
    {
        $data = new Collection($data);
        $page = $request->get('page', 1);
        $path = $request->url();

        return new LengthAwarePaginator(
            $data->forPage($page, $this->perPage),
            $data->count(),
            $this->perPage,
            $page,
            compact('path')
        );
    }

    /**
     * Get a log or fail
     *
     * @param  string  $date
     *
     * @return \Webmonks\LaraLogViewer\Entities\Log|null
     */
    protected function getLogOrFail($date)
    {
        $log = null;

        try {
            $log = $this->logViewer->get($date);
        } catch (LogNotFoundException $e) {
            abort(404, $e->getMessage());
        }

        return $log;
    }

    /**
     * Prepare chart data.
     *
     * @param  \Webmonks\LaraLogViewer\Tables\StatsTable  $stats
     *
     * @return string
     */
    protected function prepareChartData(StatsTable $stats)
    {
        $totals = $stats->totals()->all();

        return json_encode([
            'labels' => Arr::pluck($totals, 'label'),
            'datasets' => [
                [
                    'data' => Arr::pluck($totals, 'value'),
                    'backgroundColor' => Arr::pluck($totals, 'color'),
                    'hoverBackgroundColor' => Arr::pluck($totals, 'highlight'),
                ],
            ],
        ]);
    }

    /**
     * Calculate the percentage.
     *
     * @param  array  $total
     * @param  array  $names
     *
     * @return array
     */
    protected function calcPercentages(array $total, array $names)
    {
        $percents = [];
        $all = Arr::get($total, 'all');

        foreach ($total as $level => $count) {
            $percents[$level] = [
                'name' => $names[$level],
                'count' => $count,
                'percent' => $all ? round(($count / $all) * 100, 2) : 0,
            ];
        }

        return $percents;
    }
}
