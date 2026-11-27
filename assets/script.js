jQuery(function($){
    $("#ecfa-run-audit").on("click", function(){
        var btn = $(this);
        btn.prop("disabled", true).text("Running Audit...");

        $.post(ecfa_ajax.ajaxurl, {
            action: "ecfa_rerun_audit",
            nonce:  ecfa_ajax.nonce
        }, function(r){
            if(r.success){
                $("#audit-results").html(r.data.html);
            }
            btn.prop("disabled", false).text("Re-run Full Audit");
        });
    });
});