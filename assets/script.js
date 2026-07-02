/* global jQuery, patrimonio_ajax */
(function($) {
    'use strict';

    // --- Location data (same as PHP) ---
    var locais = {
        "PROCURADORIA GERAL": ["Sala da Procuradoria (Centro Administrativo)"],
        "SECRETARIA DE ADMINISTRAÇÃO E RECURSOS HUMANOS": [
            "IPRECOR – Instituto de Previdência Municipal",
            "Sala da SARH (Centro Administrativo)",
            "Sala Recepção – Saguão PMTC (Centro Administrativo)",
            "SESMT – Recursos Humanos",
            "Veículos SARH"
        ],
        "SECRETARIA DE COMUNICAÇÃO E RELAÇÕES INSTITUCIONAIS": [
            "Sala da SECOM (Centro Administrativo)",
            "Veículos SECOM"
        ],
        "SECRETARIA DE DESENVOLVIMENTO ECONÔMICO": ["UAI - Unidade de Atendimento Integrado"],
        "SECRETARIA DE DESENVOLVIMENTO SOCIAL": [
            "Abrigo Municipal I – Boa Ventura", "Abrigo Municipal II – Santana",
            "APAE – Associação Pais e Amigos dos Excepcionais", "Casa de Passagem",
            "Casa Lar – Abrigo Institucional", "Centro de Convivência Curumim",
            "Centro de Convivência do Idoso", "Conselho Tutelar", "CREAS",
            "Imóveis SEDESO", "Núcleo de Apoio Rural", "Programa Bolsa Família",
            "Programa Oportunidade Jovem", "Projeto C.R.A.S. I", "Projeto C.R.A.S. II",
            "Projeto C.R.A.S. III", "Sala da SEDESO (Centro Administrativo)",
            "SEDESO – Almoxarifado", "Veículos SEDESO"
        ],
        "SECRETARIA DE EDUCAÇÃO": [
            "Biblioteca Municipal Darcy Brasil", "Centro de Referência do Professor",
            "Creche – Bairro Nova Três Corações", "Creche Afonsina Fonseca Musa",
            "Creche Júlio Breno do Nascimento", "Creche Maristela Meliato II",
            "Creche Maristela Meliato", "Creche Professor José dos Santos Neto",
            "Creche Professor José Maria Ferreira Maciel", "Creche Professora Joana Branca do Nascimento",
            "Creche Stefânia Falcão Margotti", "Creche Terezinha Aparecida Vilela Pompeu",
            "E.E. Professor Clóvis Salgado", "E.M. Capitão Morbello Vendramini",
            "E.M. Deputado Renato Azeredo", "E.M. Dona Maria Laura",
            "E.M. José Joaquim Alves Pereira", "E.M. Maria José Coelho Neto",
            "E.M. Monsenhor José Guimarães Fonseca", "E.M. Nelson Rezende Fonseca",
            "E.M. Orlando Rezende Andrade", "E.M. Prefeito Celso Banda",
            "E.M. Professor Oscar Frattini Amzalak", "E.M. Professora Cândida Junqueira – CAIC",
            "E.M. Professora Henriqueta Gomes", "E.M. Professora Maria Evani Gomes Teles",
            "E.M. Professora Oneida Junqueira", "E.M. Rio do Peixe II", "E.M. Rotary",
            "E.M. Sagrado Coração de Jesus", "E.M. Zilah Rezende Pinto",
            "Escola – Bairro Nova Três Corações", "Imóveis SEDUC",
            "Instituto Federal Sul de Minas", "Oficina Mecânica Veículos SEDUC",
            "Sala Manutenção Informática SEDUC", "Sede da SEDUC",
            "SEDUC – Almoxarifado", "Veículos SEDUC"
        ],
        "SECRETARIA DE FINANÇAS": ["Sala da SEFIN (Centro Administrativo)", "Sala Manutenção Informática (TI)"],
        "SECRETARIA DE GOVERNO": [
            "16ª Cia. Indep. da Polícia Militar", "34ª DRSP Dep. de Trânsito",
            "34ª DRSP Polícia Civil", "Corpo de Bombeiros Militar",
            "Defensoria Pública do Município", "Gabinete do Prefeito (Centro Administrativo)",
            "Gabinete do Vice-Prefeito (Centro Administrativo)", "Imóveis Administrativos",
            "Juizado Especial Criminal", "Sala da SEGOV (Centro Administrativo)",
            "Sala da Licitação – Compras (Centro Administrativo)", "Veículos SEGOV"
        ],
        "SECRETARIA DE LAZER, TURISMO E CULTURA": [
            "Casa da Cultura Godofredo Rangel", "Casa Pelé", "Museu Ferroviário",
            "Museu Terra do Rei", "Museu", "Parque Infantil Rodrigo de Morais Abdalla",
            "Veículos SELTC"
        ],
        "SECRETARIA DE AGRICULTURA E PECUÁRIA": [
            "Balsa da Flora", "Banco de Alimentos", "Parque de Exposições",
            "Sala da SEMAP", "Serviços de Estradas", "Veículos SEMAP"
        ],
        "SECRETARIA DE CONTROLE INTERNO": [
            "Sala da SEMCI (Centro Administrativo)", "Sala do Arquivo Geral"
        ],
        "SECRETARIA DE MEIO AMBIENTE E DEFESA ANIMAL": [
            "Centro de Reabilitação – Canil", "Sala da SEMMADA (Centro Administrativo)",
            "Sala da SEMMADA (Horto)", "Veículos SEMMADA"
        ],
        "SECRETARIA DE SEGURANÇA PÚBLICA E MOBILIDADE URBANA": ["Sala da SEMOB", "Veículos SEMOB"],
        "SECRETARIA DE OBRAS E SERVIÇOS PÚBLICOS": [
            "Almoxarifado de Ferramentas", "Aterro Sanitário", "Borracharia",
            "Cemitério Municipal São João Batista", "Fábrica de Manilhas",
            "Imóveis SEMOSP", "Lavador de Veículos", "Oficina Mecânica – Máq. Pesada",
            "Sala da SEMOSP", "Sala Manutenção Elétrica", "Sala Serviço de Esgoto",
            "Sala Serviços Urbanos", "Serralheria", "Serraria", "Torre de TV",
            "Usina de Asfalto", "Veículos SEMOSP"
        ],
        "SECRETARIA DE SAÚDE": [
            "ASSODITRI – Associação dos Diabéticos", "CAPS AD – Centro de Atenção Psicossocial – Álcool e Drogas",
            "CAPS II – Centro de Atenção Psicossocial", "CAPS IJ – Centro de Atenção Psicossocial – Infanto-Juvenil",
            "Casa de Saúde Santa Fé – CER IV", "Casa de Saúde Santa Fé – Endoscopia e Colonoscopia",
            "Casa de Saúde Santa Fé – Esterilização", "Casa de Saúde Santa Fé – Fisioterapia",
            "Casa de Saúde Santa Fé – Fonoaudiologia", "Casa de Saúde Santa Fé – Oficina Ortopédica",
            "Centro de Especialidades Médicas", "Centro de Especialidades Odontológicas",
            "Centro de Saúde Amadeu Miguel (PSF 6A)", "Centro de Saúde Boa Ventura (PSF 8)",
            "Centro de Saúde CAIC (PSF 3)", "Centro de Saúde Cinturão Verde (PSF 1)",
            "Centro de Saúde Flora (PSF 6B)", "Centro de Saúde Jardim Paraíso (PSF 5)",
            "Centro de Saúde Monte Alegre (PSF 7-15)", "Centro de Saúde Nossa Senhora de Fátima (PSF 9-10)",
            "Centro de Saúde Nova Três Corações", "Centro de Saúde Parque das Colinas (PSF 12-13-14)",
            "Centro de Saúde Parque São José (PSF 11)", "Centro de Saúde Parque São Pedro (PSF 2)",
            "Centro de Saúde Novo Horizonte", "Centro de Saúde Rio do Peixe (PSF 4)",
            "Centro de Saúde Triângulo", "Centro de Saúde Vila Viana", "Clínica Central",
            "Clínica da Mulher", "Comunidade Terapêutica Projeto Vida",
            "CTA – Centro de Testagem e Aconselhamento", "Farmácia Básica Municipal",
            "Farmácia de Alto Custo", "Farmácia de Todos", "Farmácia Judicial",
            "Farmácia Popular", "Hospital São Sebastião", "Imóveis SEMS",
            "Policlínica – Administração", "Sala do Raio X", "SEMS – Administração",
            "SEMS – Almoxarifado", "SEMS – Regulação em Saúde", "Veículos SEMS",
            "Vigilância em Saúde"
        ],
        "SECRETARIA DE PLANEJAMENTO E DESENVOLVIMENTO URBANO": [
            "Sala da SEPLAN (Centro Administrativo)", "Sala Fiscalização de Obras e Posturas (Centro Administrativo)",
            "Veículos SEPLAN"
        ],
        "SECRETARIA DE ESPORTES": [
            "Estádio Municipal", "Ginásio Poliesportivo", "Imóveis SESP",
            "Parque Dondinho", "Veículos SESP"
        ]
    };

    // --- Cascading selects ---
    $(document).on('change', '.pat-secretaria', function() {
        var group = $(this).data('group');
        var secretaria = $(this).val();
        var $departamento = $('.pat-departamento[data-group="' + group + '"]');
        $departamento.empty();

        if (locais[secretaria]) {
            $departamento.append('<option value="">Selecione o Departamento</option>');
            $.each(locais[secretaria], function(i, dep) {
                $departamento.append('<option value="' + dep + '">' + dep + '</option>');
            });
        } else {
            $departamento.append('<option value="">Selecione o Departamento</option>');
        }
    });

    // --- Patrimônio number mask ---
    $(document).on('input', '#pat_numero', function() {
        var valor = this.value.replace(/\D/g, '');
        if (valor.length > 5) {
            valor = valor.substring(0, 5) + '-' + valor.substring(5, 8);
        }
        this.value = valor;
    });

    // --- Pin/Unpin location (localStorage) ---
    function patLoadPins() {
        $('.pat-pin-btn').each(function() {
            var group = $(this).data('group');
            var saved = localStorage.getItem('pat_pin_' + group);
            if (!saved) return;
            try { saved = JSON.parse(saved); } catch(e) { return; }

            var $sec = $('.pat-secretaria[data-group="' + group + '"]');
            var $dep = $('.pat-departamento[data-group="' + group + '"]');

            if (saved.secretaria && locais[saved.secretaria]) {
                $sec.val(saved.secretaria);
                $dep.empty().append('<option value="">Selecione o Departamento</option>');
                $.each(locais[saved.secretaria], function(i, dep) {
                    $dep.append('<option value="' + dep + '">' + dep + '</option>');
                });
                $dep.val(saved.departamento);
                $(this).addClass('pat-pinned');
                $(this).find('.pat-pin-icon').hide();
                $(this).find('.pat-pin-filled').show();
            }
        });
    }

    $(document).on('click', '.pat-pin-btn', function() {
        var group = $(this).data('group');
        var $sec = $('.pat-secretaria[data-group="' + group + '"]');
        var $dep = $('.pat-departamento[data-group="' + group + '"]');

        if ($(this).hasClass('pat-pinned')) {
            localStorage.removeItem('pat_pin_' + group);
            $(this).removeClass('pat-pinned');
            $(this).find('.pat-pin-icon').show();
            $(this).find('.pat-pin-filled').hide();
        } else {
            if (!$sec.val() || !$dep.val()) {
                alert('Selecione a Secretaria e o Departamento antes de fixar.');
                return;
            }
            localStorage.setItem('pat_pin_' + group, JSON.stringify({
                secretaria: $sec.val(),
                departamento: $dep.val()
            }));
            $(this).addClass('pat-pinned');
            $(this).find('.pat-pin-icon').hide();
            $(this).find('.pat-pin-filled').show();
        }
    });

    // Load pins on page ready
    $(patLoadPins);

    // --- Detail toggle (frontend) ---
    $(document).on('click', '.pat-detail-toggle', function() {
        var target = '#' + $(this).data('target');
        $(target).toggle();
        $(this).text(function(i, t) {
            return t === 'Detalhes' ? 'Fechar' : 'Detalhes';
        });
    });

    // --- Admin: Approve ---
    $(document).on('click', '.pat-approve-btn', function() {
        if (!confirm('Confirmar aprovação desta solicitação?')) return;
        var $btn = $(this);
        var id = $btn.data('id');
        $btn.prop('disabled', true).text('Aprovando...');

        $.post(patrimonio_ajax.ajax_url, {
            action: 'patrimonio_approve',
            id: id,
            nonce: patrimonio_ajax.nonce
        }, function(resp) {
            if (resp.success) {
                var $row = $btn.closest('tr');
                $row.find('.pat-badge')
                    .removeClass('pat-badge-pending')
                    .addClass(resp.data.status_class)
                    .text(resp.data.status_label);
                var badgeHtml = '<span class="pat-badge ' + resp.data.status_class + '">' + resp.data.status_label + '</span>';
                $row.find('.pat-actions').html(badgeHtml);
            } else {
                alert('Erro: ' + resp.data);
                $btn.prop('disabled', false).text('Aprovar');
            }
        }, 'json');
    });

    // --- Admin: Deny modal ---
    var currentDenyId = null;

    $(document).on('click', '.pat-deny-btn', function() {
        currentDenyId = $(this).data('id');
        $('#pat-deny-id').text(currentDenyId);
        $('#pat-deny-parecer').val('');
        $('#pat-modal-deny').show();
    });

    $('#pat-deny-cancel, .pat-modal-backdrop').on('click', function() {
        $('.pat-modal').hide();
    });

    $('#pat-deny-confirm').on('click', function() {
        var parecer = $('#pat-deny-parecer').val();
        if (!parecer.trim()) {
            alert('Informe o motivo da recusa.');
            return;
        }

        var $btn = $(this).prop('disabled', true).text('Enviando...');

        $.post(patrimonio_ajax.ajax_url, {
            action: 'patrimonio_deny',
            id: currentDenyId,
            parecer: parecer,
            nonce: patrimonio_ajax.nonce
        }, function(resp) {
            if (resp.success) {
                var $row = $('.pat-deny-btn[data-id="' + currentDenyId + '"]').closest('tr');
                $row.find('.pat-badge')
                    .removeClass('pat-badge-pending')
                    .addClass(resp.data.status_class)
                    .text(resp.data.status_label);
                $row.find('.pat-actions').html(
                    '<button class="button pat-view-parecer" data-parecer="' + parecer + '" data-aprovador="' + (resp.data.aprovador || '') + '">Ver Parecer</button>'
                );
                $('#pat-modal-deny').hide();
            } else {
                alert('Erro: ' + resp.data);
            }
            $btn.prop('disabled', false).text('Confirmar Recusa');
        }, 'json');
    });

    // --- Admin: Revert ---
    $(document).on('click', '.pat-revert-btn', function() {
        if (!confirm('Reverter esta solicitação para "Pendente"?')) return;
        var $btn = $(this);
        var id = $btn.data('id');
        $btn.prop('disabled', true).text('Revertendo...');

        $.post(patrimonio_ajax.ajax_url, {
            action: 'patrimonio_revert',
            id: id,
            nonce: patrimonio_ajax.nonce
        }, function(resp) {
            if (resp.success) {
                var $row = $btn.closest('tr');
                $row.find('.pat-badge')
                    .removeClass('pat-badge-ok pat-badge-no')
                    .addClass(resp.data.status_class)
                    .text(resp.data.status_label);
                $row.find('.pat-actions').html(
                    '<button class="button button-primary pat-approve-btn" data-id="' + id + '">Aprovar</button> ' +
                    '<button class="button pat-deny-btn" data-id="' + id + '">Recusar</button>'
                );
            } else {
                alert('Erro: ' + resp.data);
                $btn.prop('disabled', false).text('Reverter');
            }
        }, 'json');
    });

    // --- Admin: View parecer modal ---
    $(document).on('click', '.pat-view-parecer', function() {
        $('#pat-parecer-texto').text($(this).data('parecer'));
        $('#pat-parecer-aprovador').text($(this).data('aprovador') || '—');
        $('#pat-modal-parecer').show();
    });

    $('#pat-parecer-close, #pat-modal-parecer .pat-modal-backdrop').on('click', function() {
        $('#pat-modal-parecer').hide();
    });

})(jQuery);
