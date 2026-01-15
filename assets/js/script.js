// Toggle do menu lateral
document.addEventListener('DOMContentLoaded', function() {
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');

    if (sidebarCollapse) {
        sidebarCollapse.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            content.classList.toggle('active');
        });
    }

    // Fechar alerts automaticamente após 5 segundos
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });

    // Atualizar último acesso (prevenir timeout)
    let activityTimeout;
    function resetActivityTimeout() {
        clearTimeout(activityTimeout);
        // Fazer requisição AJAX para manter sessão ativa
        fetch('/cloud/actions/keep_alive.php', { method: 'POST' })
            .catch(error => console.log('Keep alive error:', error));
    }

    document.addEventListener('mousemove', resetActivityTimeout);
    document.addEventListener('keypress', resetActivityTimeout);
    document.addEventListener('click', resetActivityTimeout);
    
    // Executar keep alive a cada 5 minutos
    setInterval(resetActivityTimeout, 5 * 60 * 1000);
});

// Função para confirmar exclusão
function confirmarExclusao(mensagem = 'Tem certeza que deseja excluir este registro?') {
    return confirm(mensagem);
}

// Função para validar formulário
function validarFormulario(formId) {
    const form = document.getElementById(formId);
    if (!form) return false;

    const inputs = form.querySelectorAll('[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'var(--danger-color)';
            isValid = false;
        } else {
            input.style.borderColor = 'var(--border-color)';
        }
    });

    if (!isValid) {
        alert('Por favor, preencha todos os campos obrigatórios.');
    }

    return isValid;
}

// Carregar divisões por regional
function carregarDivisoesPorRegional(regionalId, divisaoSelectId) {
    const divisaoSelect = document.getElementById(divisaoSelectId);
    if (!divisaoSelect) return;

    // Limpar opções existentes
    divisaoSelect.innerHTML = '<option value="">Selecione...</option>';

    if (!regionalId) {
        divisaoSelect.disabled = true;
        return;
    }

    fetch(`/cloud/actions/get_divisoes_regional.php?regional_id=${regionalId}`)
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                divisaoSelect.disabled = false;
                data.forEach(divisao => {
                    const option = document.createElement('option');
                    option.value = divisao.codigo;
                    option.textContent = divisao.nome_divisao;
                    divisaoSelect.appendChild(option);
                });
            } else {
                divisaoSelect.disabled = true;
            }
        })
        .catch(error => console.error('Erro ao carregar divisões:', error));
}

// Controle de cargo - desabilitar divisão para Operacional
function controlarCampoCargo() {
    const cargoSelect = document.getElementById('cargo');
    const divisaoSelect = document.getElementById('divisao_id');

    if (!cargoSelect || !divisaoSelect) return;

    cargoSelect.addEventListener('change', function() {
        if (this.value === 'Operacional') {
            divisaoSelect.value = '';
            divisaoSelect.disabled = true;
        } else {
            divisaoSelect.disabled = false;
        }
    });

    // Executar ao carregar a página
    if (cargoSelect.value === 'Operacional') {
        divisaoSelect.value = '';
        divisaoSelect.disabled = true;
    }
}

// Modal
function abrirModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
    }
}

function fecharModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
}

// Formatar data para exibição
function formatarData(data) {
    if (!data) return '';
    const partes = data.split('-');
    if (partes.length === 3) {
        return `${partes[2]}/${partes[1]}/${partes[0]}`;
    }
    return data;
}

// Converter texto para maiúsculo automaticamente
function aplicarMaiusculo(fieldId) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    }
}

// Busca em tabela
function buscarNaTabela(inputId, tabelaId, coluna = 0) {
    const input = document.getElementById(inputId);
    const tabela = document.getElementById(tabelaId);

    if (!input || !tabela) return;

    input.addEventListener('keyup', function() {
        const filtro = this.value.toUpperCase();
        const linhas = tabela.getElementsByTagName('tr');

        for (let i = 0; i < linhas.length; i++) {
            const celula = linhas[i].getElementsByTagName('td')[coluna];
            if (celula) {
                const texto = celula.textContent || celula.innerText;
                if (texto.toUpperCase().indexOf(filtro) > -1) {
                    linhas[i].style.display = '';
                } else {
                    linhas[i].style.display = 'none';
                }
            }
        }
    });
}

// Inicializar funções ao carregar a página
document.addEventListener('DOMContentLoaded', function() {
    controlarCampoCargo();
});