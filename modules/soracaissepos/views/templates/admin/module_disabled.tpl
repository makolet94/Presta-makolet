<div id="activateScModuleMsg" class="bootstrap" style="display: none;">
    <div class="alert alert-danger"></div>
</div>
<div style="width: fit-content;margin:20px auto">
    <span id="activateScModule" class="btn btn-primary"
        data-href="{$activateurl}">{l s='Click here to activate module'}</span>
</div>

<script>
    $(document).ready(function() {
        $('#activateScModule').click(function() {
            $.ajax({
                url: $(this).data('href'),
                type: 'POST',
                success: function(jsonData) {
                    if (jsonData !== null) {
                        var obj = jQuery.parseJSON(JSON.stringify(jsonData));
                        if (obj.soracaissepos.status == false) {
                            $('#activateScModuleMsg').show().find('.alert').html(obj.soracaissepos.msg);
                        } else {
                          window.location.reload(true);
                        }
                    }
                }
            });
        });
    });
</script>