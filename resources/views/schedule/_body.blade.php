@if (isset($page['halves']))
    <table class="twoup"><tr>
        <td class="half-cell">@include('schedule._table', ['page' => ['columns' => $page['columns'], 'months' => $page['halves'][0]], 'class' => 'half'])</td>
        <td class="gap"></td>
        <td class="half-cell">@include('schedule._table', ['page' => ['columns' => $page['columns'], 'months' => $page['halves'][1]], 'class' => 'half'])</td>
    </tr></table>
@else
    @include('schedule._table', ['page' => $page])
@endif
