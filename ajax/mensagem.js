function mostrarMensagem(mensagem, tipo = 'success') {
  let msgDiv = document.querySelector('.message');
  if (msgDiv) {
    msgDiv.style.animation = 'fadeOut 0.3s ease forwards';
    setTimeout(() => msgDiv.remove(), 300);
  }
  msgDiv = document.createElement('div');
  msgDiv.className = 'message ' + tipo;
  let icon = '';
  switch(tipo) {
    case 'success': icon = '<i class="fas fa-check-circle"></i>'; break;
    case 'error': icon = '<i class="fas fa-exclamation-circle"></i>'; break;
    case 'warning': icon = '<i class="fas fa-exclamation-triangle"></i>'; break;
    case 'info': icon = '<i class="fas fa-info-circle"></i>'; break;
    default: icon = '<i class="fas fa-info-circle"></i>';
  }
  msgDiv.innerHTML = `<div class="message-content">${icon}<span>${mensagem}</span></div>`;
  const closeBtn = document.createElement('button');
  closeBtn.className = 'message-close';
  closeBtn.innerHTML = '<i class="fas fa-times"></i>';
  closeBtn.onclick = () => {
    msgDiv.style.animation = 'fadeOut 0.3s ease forwards';
    setTimeout(() => msgDiv.remove(), 300);
  };
  msgDiv.appendChild(closeBtn);
  document.body.prepend(msgDiv);
  setTimeout(() => { msgDiv.style.animation = 'fadeIn 0.3s ease forwards'; }, 10);
  let timeoutId = setTimeout(() => {
    msgDiv.style.animation = 'fadeOut 0.3s ease forwards';
    setTimeout(() => msgDiv.remove(), 300);
  }, 5000);
  msgDiv.onmouseenter = () => clearTimeout(timeoutId);
  msgDiv.onmouseleave = () => {
    timeoutId = setTimeout(() => {
      msgDiv.style.animation = 'fadeOut 0.3s ease forwards';
      setTimeout(() => msgDiv.remove(), 300);
    }, 2000);
  };
}