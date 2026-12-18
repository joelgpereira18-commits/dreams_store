// eliminar_produto.js
function confirmarEliminacaoProduto(event, nomeProduto) {
    event.preventDefault(); // Impede o envio imediato do formulário
    
    const resposta = confirm(`⚠️ Tem a certeza que deseja eliminar o produto?\n\nProduto: "${nomeProduto}"\n\nEsta ação é irreversível!`);
    
    if (resposta) {
        // Se confirmar, envia o formulário
        event.target.closest('form').submit();
        return true;
    }
    // Se cancelar, retorna false para impedir o envio
    return false;
}

function limparSubcategorias() {
    const resposta = confirm("⚠️ Tem a certeza que deseja limpar subcategorias vazias?\n\nEsta ação irá remover todas as subcategorias sem produtos associados.");
    
    if (resposta === true) {
        window.location.href = "../admin/gerir_produtos.php?acao=limpar_subcategorias";
    }
}

function eliminarImagem(produtoId, imagemId) {
    const resposta = confirm("⚠️ Tem a certeza que deseja eliminar esta imagem?\n\nEsta ação é irreversível!");
    
    if (resposta === true) {
        window.location.href = `../admin/gerir_produtos.php?acao=eliminar_imagem&id=${produtoId}&imagem_id=${imagemId}`;
    }
}

// Inicialização quando o DOM carrega
document.addEventListener('DOMContentLoaded', function() {
    // Botões de eliminar imagem
    const botoesEliminarImagem = document.querySelectorAll('.eliminar-imagem-btn');
    botoesEliminarImagem.forEach(botao => {
        botao.addEventListener('click', function() {
            const produtoId = this.getAttribute('data-produto-id');
            const imagemId = this.getAttribute('data-imagem-id');
            eliminarImagem(produtoId, imagemId);
        });
    });
});