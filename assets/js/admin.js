(function($){
    'use strict';

    $(document).ready(function(){

        // Re-run full audit button
        $('#ecfa-run-audit').on('click', function(e){
            e.preventDefault();

            var $btn = $(this);
            $btn.prop('disabled', true).text('Running Audit...');

            $.ajax({
                url: ecfa_ajax_vars.ajax_url,
                method: 'POST',
                data: {
                    action: 'ecfa_run_audit',
                    nonce: ecfa_ajax_vars.nonce
                },
                success: function(response){
                    if(response.success && response.data) {
                        $('#ecfa-audit-results').html( buildAuditHTML(response.data) );
                    } else {
                        alert('Failed to run audit. Try again.');
                    }
                },
                error: function(){
                    alert('AJAX error. Check console.');
                },
                complete: function(){
                    $btn.prop('disabled', false).text('Re-run Full Audit');
                }
            });
        });

        /**
         * Build HTML from audit data
         */
        function buildAuditHTML(data) {
            var html = '';

            $.each(data, function(sectionKey, section) {
                html += '<div class="ecfa-card">';
                html += '<h3>' + section.title + '</h3>';
                if(section.checks && section.checks.length > 0){
                    html += '<table class="ecfa-audit-table">';
                    html += '<thead><tr><th>Check</th><th>Status</th><th>Details</th></tr></thead><tbody>';
                    $.each(section.checks, function(i, check){
                        var statusClass = 'ecfa-info';
                        if(check.status === 'pass') statusClass = 'ecfa-pass';
                        if(check.status === 'fail') statusClass = 'ecfa-fail';
                        if(check.status === 'warning') statusClass = 'ecfa-warning';

                        html += '<tr>';
                        html += '<td>' + check.label + '</td>';
                        html += '<td class="' + statusClass + '">' + check.status.charAt(0).toUpperCase() + check.status.slice(1) + '</td>';
                        html += '<td>' + check.message + '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody></table>';
                }
                html += '</div>';
            });

            return html;
        }

    });

})(jQuery);