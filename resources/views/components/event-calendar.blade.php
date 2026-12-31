{{--
    Month calendar, Monday first: <x-event-calendar :month="$month" :events="$events" />
    $month is the first day of the month. A table follows the page direction, so in Arabic
    Monday is on the right without extra work. On a phone, days show a count, not titles.
--}}
@props(['month', 'events'])

@php
    $byDay = $events->groupBy(fn ($event) => $event->date->day);
    // Empty cells before day 1 and after the last day, so that every week has 7 cells.
    $cells = [...array_fill(0, $month->dayOfWeekIso - 1, null), ...range(1, $month->daysInMonth)];
    $weeks = array_chunk(array_pad($cells, (int) ceil(count($cells) / 7) * 7, null), 7);
    $monday = $month->startOfWeek(\Carbon\CarbonInterface::MONDAY)->locale(app()->getLocale());
    $maxTitles = 3;
@endphp

<table class="w-full table-fixed border-collapse text-sm">
    <thead>
        <tr>
            @foreach (range(0, 6) as $offset)
                @php $weekday = $monday->addDays($offset); @endphp
                <th scope="col" class="px-0.5 py-2 text-center text-xs font-medium text-slate-600 sm:text-sm">
                    <span class="sm:hidden" aria-hidden="true">{{ $weekday->minDayName }}</span>
                    <span class="sr-only sm:not-sr-only">{{ $weekday->dayName }}</span>
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($weeks as $week)
            <tr>
                @foreach ($week as $day)
                    @if ($day === null)
                        <td class="border border-slate-200 bg-slate-50"></td>
                    @else
                        @php
                            $dayEvents = $byDay->get($day, collect());
                            $isToday = $month->setDay($day)->isToday();
                        @endphp
                        <td class="h-14 border border-slate-200 p-1 text-start align-top sm:h-24" @if ($isToday) aria-current="date" @endif>
                            <span class="inline-flex size-6 items-center justify-center rounded-full text-xs {{ $isToday ? 'bg-brand-700 font-semibold text-white' : 'text-slate-600' }}">{{ $day }}</span>

                            @if ($dayEvents->isNotEmpty())
                                <span class="mx-auto mt-0.5 block w-fit rounded-full bg-brand-100 px-2 text-xs font-semibold text-brand-800 sm:hidden"
                                      aria-label="{{ __('Events: :count', ['count' => $dayEvents->count()]) }}">{{ $dayEvents->count() }}</span>

                                <ul class="mt-1 hidden space-y-1 sm:block">
                                    @foreach ($dayEvents->take($maxTitles) as $event)
                                        <li>
                                            <a href="{{ route('events.show', $event) }}" title="{{ $event->title }}" dir="auto"
                                               class="block truncate rounded bg-brand-50 px-1.5 py-0.5 text-xs text-brand-800 hover:bg-brand-100">{{ $event->title }}</a>
                                        </li>
                                    @endforeach
                                    @if ($dayEvents->count() > $maxTitles)
                                        <li class="px-1.5 text-xs text-slate-500">{{ __('and :count more', ['count' => $dayEvents->count() - $maxTitles]) }}</li>
                                    @endif
                                </ul>
                            @endif
                        </td>
                    @endif
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
