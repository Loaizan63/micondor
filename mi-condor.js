document.addEventListener('DOMContentLoaded', () => {
  const modal = document.getElementById('modal');
  const form = document.getElementById('formEditar');
  const toast = document.getElementById('toast');
  const fileInput = document.getElementById('fileInput');
  const dropZone = document.getElementById('drop-zone');
  const fileNameDisplay = document.getElementById('fileName');
  const spinner = document.getElementById("spinnerOverlay");

  // Abrir modal con datos del scout
  document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const scout = JSON.parse(btn.dataset.scout);
      document.getElementById('Id').value = scout.scoutID;
      document.getElementById('Name').value = scout.Name;
      document.getElementById('Last_name').value = scout.Last_name;
      document.getElementById('cel').value = scout.cel;
      document.getElementById('email').value = scout.email;
      modal.classList.remove('hidden');
      modal.classList.add('flex');
    });
  });

  // Cerrar modal
  window.cerrarModal = function () {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  };

  // Mostrar menú móvil
  const toggle = document.getElementById('menuToggle');
  if (toggle) {
    toggle.addEventListener('click', () => {
      document.getElementById('menu').classList.toggle('hidden');
    });
  }

  // Mostrar toast de confirmación
  window.mostrarToast = function (msg = 'Actualizado correctamente') {
    const texto = document.getElementById('toast-text');
    texto.textContent = msg;
    toast.classList.remove('hidden', 'opacity-0');
    setTimeout(() => toast.classList.add('opacity-0'), 2500);
    setTimeout(() => toast.classList.add('hidden'), 3000);
  };

  // Dropzone para subir PDF
  dropZone?.addEventListener('click', () => fileInput.click());

  dropZone?.addEventListener('dragover', e => {
    e.preventDefault();
    dropZone.classList.add('border-yellow-500', 'bg-yellow-50');
  });

  dropZone?.addEventListener('dragleave', () => {
    dropZone.classList.remove('border-yellow-500', 'bg-yellow-50');
  });

  dropZone?.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('border-yellow-500', 'bg-yellow-50');
    const file = e.dataTransfer.files[0];
    if (file && file.type === "application/pdf") {
      fileInput.files = e.dataTransfer.files;
      fileNameDisplay.textContent = "📎 " + file.name;
    } else {
      fileNameDisplay.textContent = "❌ Solo se permiten archivos PDF.";
    }
  });

  fileInput?.addEventListener('change', () => {
    fileNameDisplay.textContent = fileInput.files.length > 0 ? "📎 " + fileInput.files[0].name : "";
  });

  // Mostrar spinner al enviar formulario
  form?.addEventListener("submit", function () {
    spinner?.classList.remove("hidden");
  });
});
