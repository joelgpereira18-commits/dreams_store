
<style>
  .confirm-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 10001;
}

.confirm-content {
    background-color: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    max-width: 400px;
    width: 90%;
    text-align: center;
}

.confirm-title {
    font-size: 20px;
    font-weight: bold;
    margin-bottom: 15px;
    color: var(--black);
}

.confirm-message {
    margin-bottom: 25px;
    color: var(--brown);
    line-height: 1.5;
}

.confirm-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
}

.confirm-btn {
    padding: 12px 25px;
    border: none;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    min-width: 100px;
}

.confirm-btn.ok {
    background-color: var(--gold);
    color: var(--black);
}

.confirm-btn.ok:hover {
    background-color: #c19b2e;
}

.confirm-btn.cancel {
    background-color: var(--light-gray);
    color: var(--black);
}

.confirm-btn.cancel:hover {
    background-color: #d0d0d0;
}

.custom-message {
    padding: 15px 20px;
    margin: 20px 50px;
    border-radius: 8px;
    font-weight: 500;
    border-left: 4px solid;
    position: fixed;
    top: 100px;
    right: 20px;
    z-index: 10000;
    min-width: 300px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    animation: slideIn 0.3s ease-out;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.custom-message.success {
    background-color: #f0f9f0;
    color: #2e8b57;
    border-left-color: #2e8b57;
}

.custom-message.error {
    background-color: #fef0f0;
    color: #d95555;
    border-left-color: #d95555;
}

.custom-message.warning {
    background-color: #fffbf0;
    color: #b38b00;
    border-left-color: #ffc107;
}

.custom-message.info {
    background-color: #f0f8ff;
    color: #2c5aa0;
    border-left-color: #2c5aa0;
}

.custom-message-close {
    background: none;
    border: none;
    cursor: pointer;
    margin-left: 10px;
    font-size: 16px;
    opacity: 0.7;
    padding: 5px;
    border-radius: 3px;
}

.custom-message-close:hover {
    opacity: 1;
    background-color: rgba(0,0,0,0.1);
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateX(100%);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

@keyframes slideOut {
    from {
        opacity: 1;
        transform: translateX(0);
    }
    to {
        opacity: 0;
        transform: translateX(100%);
    }
}
</style>

<div id="custom-message-container" style="position: fixed; top: 100px; right: 20px; z-index: 10000;"></div>
<script>
// ✅ SISTEMA DE MENSAGENS PERSONALIZADAS (O TEU CÓDIGO ORIGINAL MELHOR)
function showCustomMessage(message, type = 'success') {
    const container = document.getElementById('custom-message-container');
    
    // Limpar mensagens existentes
    container.innerHTML = '';
    
    const messageDiv = document.createElement('div');
    messageDiv.className = `custom-message ${type}`;
    messageDiv.innerHTML = `
        <div style="flex: 1;">${message}</div>
        <button class="custom-message-close" onclick="this.parentElement.remove()">✕</button>
    `;
    
    container.appendChild(messageDiv);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (messageDiv.parentElement) {
            messageDiv.style.animation = 'slideOut 0.3s ease-in forwards';
            setTimeout(() => messageDiv.remove(), 300);
        }
    }, 5000);
}

// ✅ FUNÇÃO ESPECÍFICA PARA MOSTRAR MENSAGEM DE CONSTRAINT
function showConstraintMessage() {
    const message = "Não é possível eliminar o produto. Este produto está atualmente na lista de desejos ou carrinho de compras de clientes.";
    showCustomMessage(message, 'error');
}

// ✅ SUBSTITUIÇÃO COMPLETA DO ALERT - IMPEDIR COMPLETAMENTE
const originalAlert = window.alert;
window.alert = function(message) {
    showCustomMessage(message, 'info');
    return false;
};

// ✅ SUBSTITUIÇÃO COMPLETA DO CONFIRM
const originalConfirm = window.confirm;
window.confirm = function(message) {
    return new Promise((resolve) => {
        showConfirmModal(message, resolve);
    });
};

// ✅ MODAL DE CONFIRMAÇÃO PERSONALIZADO (O TEU CÓDIGO)
function showConfirmModal(message, callback) {
    const modal = document.createElement('div');
    modal.className = 'confirm-modal';
    modal.innerHTML = `
        <div class="confirm-content">
            <div class="confirm-title">Confirmação</div>
            <div class="confirm-message">${message}</div>
            <div class="confirm-buttons">
                <button class="confirm-btn ok" onclick="closeConfirmModal(true)">OK</button>
                <button class="confirm-btn cancel" onclick="closeConfirmModal(false)">Cancelar</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    window.currentConfirmCallback = callback;
    window.currentConfirmModal = modal;
}

function closeConfirmModal(result) {
    if (window.currentConfirmCallback) {
        window.currentConfirmCallback(result);
    }
    if (window.currentConfirmModal) {
        window.currentConfirmModal.remove();
    }
    window.currentConfirmCallback = null;
    window.currentConfirmModal = null;
}

// ✅ INTERCEPTAÇÃO FETCH MELHORADA - COM TRATAMENTO DE CONSTRAINTS
const originalFetch = window.fetch;
window.fetch = function(...args) {
    const url = args[0];
    
    // 🔥 LISTA MUITO ESPECÍFICA - SÓ O QUE PRECISA MENSAGENS
    const urlsParaInterceptar = [
        '../ajax/adicionar_carrinho.php',
        '../ajax/adicionar_desejo.php', 
        '../ajax/remover_carrinho.php',
        '../ajax/remover_desejo.php',
        'eliminar_produto.php',
        'apagar_produto.php'
    ];
    
    const deveInterceptar = typeof url === 'string' && 
        urlsParaInterceptar.some(actionUrl => url.includes(actionUrl));
    
    // Se NÃO for para interceptar, faz fetch normal SEM tratamento
    if (!deveInterceptar) {
        return originalFetch.apply(this, args);
    }
    
    // ✅ SÓ INTERCEPTA URLs ESPECÍFICAS
    return originalFetch.apply(this, args).then(response => {
        return response.clone().text().then(text => {
            try {
                const data = JSON.parse(text);
                
                // TRATAMENTO DE ERROS DE CONSTRAINT PRIMEIRO
                if (data.mensagem || data.message) {
                    const errorMessage = data.mensagem || data.message;
                    
                    // Verificar se é erro de constraint
                    if (errorMessage.includes('listadesejos_ibfk') || 
                        errorMessage.includes('foreign key constraint') ||
                        errorMessage.includes('Cannot delete') ||
                        errorMessage.includes('lista de desejos') ||
                        errorMessage.includes('carrinho de compras')) {
                        showConstraintMessage();
                        return response; // Já foi tratado
                    }
                    
                    // Mensagens normais
                    if (data.status === 'sucesso' || data.tipo === 'success' || data.success) {
                        showCustomMessage(errorMessage, 'success');
                    } else if (data.status === 'erro' || data.tipo === 'error') {
                        showCustomMessage(errorMessage, 'error');
                    }
                }
            } catch (e) {
                // Se não for JSON, verificar se contém erros de constraint
                if (text.includes('listadesejos_ibfk') || 
                    text.includes('foreign key constraint') ||
                    text.includes('Cannot delete')) {
                    showConstraintMessage();
                    return response;
                }
            }
            return response;
        });
    }).catch(error => {
        showCustomMessage('Erro de conexão com o servidor', 'error');
        throw error;
    });
};

// ✅ FUNÇÃO ESPECÍFICA PARA ELIMINAR PRODUTO COM TRATAMENTO DE ERROS
async function eliminarProduto(produtoId, produtoNome) {
    const confirmado = await showConfirmModal(`Tem a certeza que deseja eliminar o produto "${produtoNome}"?`);
    
    if (!confirmado) {
        return; // Usuário cancelou
    }
    
    try {
        const response = await fetch(`eliminar_produto.php?id=${produtoId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            }
        });
        
        const text = await response.text();
        
        try {
            const data = JSON.parse(text);
            
            if (data.success) {
                showCustomMessage(data.mensagem || 'Produto eliminado com sucesso', 'success');
                // Atualizar a lista após 1.5 segundos
                setTimeout(() => window.location.reload(), 1500);
            } else {
                // Verificar se é erro de constraint
                if (data.mensagem && (data.mensagem.includes('listadesejos_ibfk') || 
                    data.mensagem.includes('foreign key constraint') ||
                    data.mensagem.includes('Cannot delete'))) {
                    showConstraintMessage();
                } else {
                    showCustomMessage(data.mensagem || 'Erro ao eliminar produto', 'error');
                }
            }
        } catch (e) {
            // Se a resposta não for JSON, verificar se tem erro de constraint
            if (text.includes('listadesejos_ibfk') || 
                text.includes('foreign key constraint') ||
                text.includes('Cannot delete')) {
                showConstraintMessage();
            } else {
                showCustomMessage('Erro inesperado ao eliminar produto', 'error');
            }
        }
    } catch (error) {
        showCustomMessage('Erro de conexão com o servidor', 'error');
        console.error('Erro:', error);
    }
}

// ✅ FUNÇÕES ESPECÍFICAS DO SITE (MANTIDAS DO TEU CÓDIGO)
document.addEventListener('DOMContentLoaded', function() {
      // Substituir adicionarAosDesejos
    if (typeof adicionarAosDesejos === 'function') {
        const originalAdicionarDesejos = adicionarAosDesejos;
        window.adicionarAosDesejos = function(produtoId) {
            event.stopPropagation();

            <?php if (!isset($_SESSION['cliente_id'])): ?>
                showCustomMessage('É necessário estar logado para adicionar aos desejos!', 'warning');
                return false;
            <?php endif; ?>

            const formData = new FormData();
            formData.append('produto_id', produtoId);
            formData.append('ajax', 1);

            fetch('../ajax/adicionar_desejo.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomMessage(data.message || 'Produto adicionado aos desejos!', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showCustomMessage(data.message || 'Erro ao adicionar produto aos desejos', 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showCustomMessage('Erro ao adicionar produto aos desejos', 'error');
            });
        };
    }

    // Substituir adicionarAoCarrinho
    if (typeof adicionarAoCarrinho === 'function') {
        const originalAdicionarCarrinho = adicionarAoCarrinho;
        window.adicionarAoCarrinho = function(produtoId) {
            event.stopPropagation();
            
            <?php if (!isset($_SESSION['cliente_id'])): ?>
                showCustomMessage('É necessário estar logado para adicionar ao carrinho!', 'warning');
                return false;
            <?php endif; ?>
            
            const formData = new FormData();
            formData.append('idProduto', produtoId);

            fetch('../ajax/adicionar_carrinho.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'sucesso' || data.tipo === 'success') {
                    showCustomMessage(data.mensagem || 'Produto adicionado ao carrinho!', 'success');
                    
                    const cartCountElement = document.querySelector('.cart-count');
                    if (cartCountElement && data.cartCount !== undefined) {
                        cartCountElement.textContent = data.cartCount;
                    }
                } else {
                    showCustomMessage(data.mensagem || 'Erro ao adicionar produto ao carrinho', 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showCustomMessage('Erro ao adicionar produto ao carrinho', 'error');
            });
        };
    }

    // Substituir removerDosDesejos
    if (typeof removerDosDesejos === 'function') {
        const originalRemoverDosDesejos = removerDosDesejos;
        window.removerDosDesejos = function(produtoId) {
            showConfirmModal('Deseja remover este produto dos seus favoritos?', function(result) {
                if (result) {
                    const formData = new FormData();
                    formData.append('produto_id', produtoId);
                    formData.append('csrf_token', '<?php echo generateCsrfToken(); ?>');

                    fetch('../ajax/remover_desejo.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showCustomMessage('Produto removido dos favoritos!', 'success');
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            showCustomMessage('Erro ao remover produto dos favoritos', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        showCustomMessage('Erro ao remover produto dos favoritos', 'error');
                    });
                }
            });
        };
    }
});

// ✅ PREVENIR ALERTS EM TODOS OS CENÁRIOS
window.addEventListener('beforeunload', function() {
    window.alert = function() { return false; };
    window.confirm = function() { return false; };
});

console.log('✅ Sistema de mensagens carregado - Com mensagem específica para constraints');
</script>