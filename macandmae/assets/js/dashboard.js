$(function () {
    $('.dashboard-total-table').DataTable({
        order: [[0, 'asc']],
        pageLength: 25,
        responsive: true
    });

    $('.dashboard-group-select').on('change', function () {
        const selected = $(this).val();
        const $results = $('#' + $(this).data('target'));

        $results.find('.dashboard-empty-state').toggleClass('d-none', selected !== '');
        $results.find('.dashboard-result-panel').addClass('d-none');

        if (selected !== '') {
            $results.find(`.dashboard-result-panel[data-group="${selected}"]`).removeClass('d-none');
        }
    });
});
