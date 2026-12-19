document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.mrdef-ajax-toggle').forEach(function (checkbox) {

        checkbox.addEventListener('change', function () {

            const data = new FormData();
            data.append('action', 'rpmrdef_toggle_setting');
            data.append('nonce', mrdefSettings.nonce);
            data.append('option', this.dataset.option);
            data.append('value', this.checked ? 1 : 0);

            fetch(ajaxurl, {
                method: 'POST',
                body: data
            })
            .then(resp => resp.json())
            .then(json => {
                if (!json.success) {
                    this.checked = !this.checked;
                    alert('Erro ao salvar configuração');
                }
            })
            .catch(() => {
                this.checked = !this.checked;
                alert('Erro de comunicação');
            });
        });

    });

});
