const btnMenu = document.getElementById("menu-botao");
const navMenu = document.getElementById("menu-principal");

if (btnMenu && navMenu) {
  btnMenu.addEventListener("click", () => {
    navMenu.classList.toggle("hidden");
  });
}