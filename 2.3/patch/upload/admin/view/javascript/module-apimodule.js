$(document).ready(function () {
    $("body").delegate("table.apimodule button.delete", "click", function () {
        var data = {
            'device_id': $(this).data('device_id'),
            'site_id': $('#site_id').val()
        };
        var tr = $(this).closest("tr");
        var spinner = tr.find(".spinner");
        spinner.show();
        $.ajax({
            type: "POST",
            url: $('#delete_action').val(),
            data: data,
            success: function (response) {
                if (response.status == 'success') {
                    tr.remove();
                    $("div.deleted").show();
                } else if (response.status == 'error') {
                    $("div.not_deleted").show();
                }
            },
            error: function (response) {
            },
            complete: function () {
                $(".spinner").hide();
            },
            dataType: 'json'
        });
    });

    $('button.close').on('click', function () {
        $(this).closest('div').hide();
    });
});

// Mobile pairing: create a one-time code, draw the QR in the browser (the code never leaves this server), revoke devices.
$(document).ready(function () {
    $('#button-pair').on('click', function () {
        var btn = $(this);
        btn.prop('disabled', true);
        $.ajax({
            type: 'POST',
            url: $('#pair_action').val(),
            data: {device_name: $('#input-device-name').val()},
            dataType: 'json',
            success: function (json) {
                if (json.error) {
                    $('#pair-result').hide();
                    alert(json.error);
                    return;
                }
                var qr = qrcode(0, 'M');
                qr.addData(json.payload);
                qr.make();
                $('#pair-qr').html(qr.createImgTag(5, 12));
                $('#pair-payload').val(json.payload);
                $('#pair-code').text(json.code);
                $('#pair-result').show();
            },
            error: function () {
                alert($('#pair_error').val());
            },
            complete: function () {
                btn.prop('disabled', false);
            }
        });
    });

    $('body').delegate('button.revoke-connection', 'click', function () {
        if (!confirm($('#revoke_confirm').val())) {
            return;
        }
        var tr = $(this).closest('tr');
        $.post($('#revoke_action').val(), {id: $(this).data('id')}, function (json) {
            if (json.success) {
                tr.remove();
            } else {
                alert(json.error || $('#pair_error').val());
            }
        }, 'json');
    });
});
