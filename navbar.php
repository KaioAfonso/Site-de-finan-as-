<?php
$destinoLogo = isset($_SESSION['cd_usuario']) ? 'menu.php' : 'index.php';
?>
<header class="navbar">
    <a href="<?php echo $destinoLogo; ?>" class="logo-link" title="Início">
        <img src="logo.png" alt="Logo Save Coin" class="navbar-logo blend-logo">
    </a>

    <img src="logo 2.png" alt="SAVE COIN" class="navbar-wordmark">

    <div class="navbar-menu-wrapper">
        <button type="button" class="menu-btn" onclick="toggleDropdownMenu()" title="Menu">
            <i class="fa-solid fa-bars"></i>
        </button>

        <nav class="dropdown-menu" id="dropdown-menu">
            <a href="<?php echo $destinoLogo; ?>" class="dropdown-item">
                <i class="fa-solid fa-house"></i>
                <span>INÍCIO</span>
            </a>
            <a href="dicas.php" class="dropdown-item">
                <i class="fa-solid fa-lightbulb"></i>
                <span>DICAS</span>
            </a>
            <a href="perfil.php" class="dropdown-item">
                <i class="fa-regular fa-circle-user"></i>
                <span>PERFIL</span>
            </a>
            <a href="logout.php" class="dropdown-item">
                <i class="fa-solid fa-door-open"></i>
                <span>SAIR</span>
            </a>
        </nav>
    </div>
</header>

<script>
    function toggleDropdownMenu() {
        const menu = document.getElementById('dropdown-menu');
        menu.classList.toggle('show');
    }


    document.addEventListener('click', function(event) {
        const wrapper = document.querySelector('.navbar-menu-wrapper');
        const menu = document.getElementById('dropdown-menu');
        if (wrapper && menu && !wrapper.contains(event.target)) {
            menu.classList.remove('show');
        }
    });
</script>