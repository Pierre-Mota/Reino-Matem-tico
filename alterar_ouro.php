/* 1. FUNDO E CONFIGURAÇÕES GERAIS */
body {
    background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('../fundo.jpg') no-repeat center center fixed;
    background-size: cover;
    color: #F0E6D2;
    font-family: 'Segoe UI', Tahoma, sans-serif;
    margin: 0;
    overflow-x: hidden;
}

/* 2. TELA DE LOGIN (CENTRALIZAÇÃO) */
.caixa-centralizada {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

.formulario-rpg {
    background: rgba(1, 10, 19, 0.95);
    border: 2px solid #C89B3C;
    padding: 50px;
    border-radius: 10px;
    backdrop-filter: blur(20px);
    width: 400px;
    text-align: center;
    box-shadow: 0 0 40px rgba(0, 0, 0, 0.8);
}

.titulo-hextech {
    color: #C89B3C;
    font-size: 32px;
    margin-bottom: 20px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.btn-azul-brilhante {
    background: linear-gradient(to bottom, #005A82, #002D41);
    color: #C89B3C;
    border: 1px solid #C89B3C;
    padding: 15px;
    width: 100%;
    font-weight: bold;
    cursor: pointer;
    box-shadow: 0 0 15px rgba(0, 90, 130, 0.7);
    transition: 0.3s;
    margin-top: 15px;
}

.btn-azul-brilhante:hover {
    box-shadow: 0 0 25px rgba(85, 170, 255, 1);
    filter: brightness(1.2);
}

/* 3. PAINEL DO JOGADOR (LAYOUT) */
.layout-rpg {
    display: grid;
    grid-template-columns: 280px 1fr 100px;
    gap: 30px;
    padding: 120px 40px 40px 40px;
    max-width: 1400px;
    margin: 0 auto;
}

.coluna-perfil, .coluna-missoes {
    background: rgba(1, 10, 19, 0.8);
    backdrop-filter: blur(12px);
    border: 1px solid #C89B3C;
    padding: 25px;
    border-radius: 4px;
}

/* 4. ESCUDO DO CLÃ (FIXO) */
.badge-renegado {
    position: fixed; /* Isso impede que ele empurre o layout */
    top: 20px;
    left: 20px;
    display: flex;
    align-items: center;
    background: rgba(0, 0, 0, 0.8);
    padding: 10px 20px;
    border-radius: 50px;
    border: 1px solid #C89B3C;
    z-index: 1000;
}

.escudo-container img {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit: cover;
}

/* 5. BOTÕES CIRCULARES */
.coluna-botoes { display: flex; flex-direction: column; align-items: center; }
.btn-circular {
    width: 65px; height: 65px; border-radius: 50%;
    background: #010A13; border: 2px solid #C89B3C;
    color: #C89B3C; display: flex; justify-content: center; align-items: center;
    font-size: 26px; text-decoration: none; margin-bottom: 20px;
    transition: 0.3s;
}
.btn-circular:hover { transform: scale(1.1); box-shadow: 0 0 20px #C89B3C; }

/* 6. BARRAS DE STATUS */
.stat-row { margin-bottom: 10px; }
.bar-bg { background: #1e2328; height: 8px; border: 1px solid #5c5b57; }
.bar-fill.hp { background: linear-gradient(to right, #ee5a5a, #800); height: 100%; }
.bar-fill.xp { background: linear-gradient(to right, #c89b3c, #785a28); height: 100%; }

/* Container da Música */
.music-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
}

/* O Botão Estilizado */
#btn-musica {
    background: radial-gradient(circle, #1e2328 0%, #010a13 100%);
    border: 2px solid #c89b3c;
    color: #c89b3c;
    padding: 10px 20px;
    border-radius: 30px;
    cursor: pointer;
    font-family: 'Beaufort for LOL', serif; /* Ou uma fonte medieval */
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.3s ease;
    box-shadow: 0 0 15px rgba(200, 155, 60, 0.4);
    text-transform: uppercase;
    letter-spacing: 2px;
}

#btn-musica:hover {
    background: #c89b3c;
    color: #010a13;
    box-shadow: 0 0 25px #c89b3c;
    transform: scale(1.05);
}

/* Animação quando a música está tocando */
#btn-musica.tocando {
    border-color: #00d1ff;
    color: #00d1ff;
    box-shadow: 0 0 20px rgba(0, 209, 255, 0.6);
    animation: glow-pulse 2s infinite;
}

@keyframes glow-pulse {
    0% { box-shadow: 0 0 5px rgba(0, 209, 255, 0.4); }
    50% { box-shadow: 0 0 20px rgba(0, 209, 255, 0.8); }
    100% { box-shadow: 0 0 5px rgba(0, 209, 255, 0.4); }
}

/* Efeito de Pulso no Escudo quando toca música */
@keyframes pulse {
    0% { transform: scale(1); filter: brightness(1); }
    50% { transform: scale(1.05); filter: brightness(1.3); }
    100% { transform: scale(1); filter: brightness(1); }
}
/* FUNDO DO LOGIN */
.corpo-login {
    background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('../tela_login.jpg') no-repeat center center fixed !important;
    background-size: cover !important;
}

/* FUNDO DA LOJA */
.corpo-loja {
    background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('../fundo_loja.jpg') no-repeat center center fixed !important;
    background-size: cover !important;
}

/* FUNDO DO RANKING */
.corpo-ranking {
    background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.7)), url('../fundo.jpg') no-repeat center center fixed !important;
    background-size: cover !important;
}

/* BOTÃO VOLTAR (ESTILO RPG) */
.btn-voltar {
    display: inline-block;
    margin: 20px;
    padding: 10px 25px;
    background: #010A13;
    border: 2px solid #C89B3C;
    color: #C89B3C;
    text-decoration: none;
    font-weight: bold;
    text-transform: uppercase;
    transition: 0.3s;
}
.btn-voltar:hover {
    background: #C89B3C;
    color: #010A13;
    box-shadow: 0 0 15px #C89B3C;
}

/* Animação do Pergaminho */
.pergaminho-real {
    background: #f4e4bc; /* Cor de papel antigo */
    color: #2c1d05;
    padding: 20px;
    border-left: 10px solid #8b4513;
    border-right: 10px solid #8b4513;
    border-radius: 5px;
    box-shadow: 0 0 15px rgba(0,0,0,0.5);
    margin: 20px auto;
    max-width: 80%;
    position: relative;
    animation: abrirPergaminho 1.5s ease-out;
}

@keyframes abrirPergaminho {
    from { transform: scaleY(0); opacity: 0; }
    to { transform: scaleY(1); opacity: 1; }
}

/* Subtítulo da tela de login */
.subtitulo-login {
    color: #888;
    margin-bottom: 20px;
}

/* Campos de input do login */
.campo-login {
    width: 100%;
    padding: 14px 16px;
    margin-bottom: 15px;
    background: #010a13;
    border: 1px solid #c89b3c;
    border-radius: 6px;
    color: #f0e6d3;
    font-size: 15px;
    box-sizing: border-box;
    transition: border-color 0.3s, box-shadow 0.3s;
    outline: none;
}

/* Efeito dourado brilhante ao clicar no campo */
.campo-login:focus {
    border-color: #f0c060;
    box-shadow: 0 0 10px rgba(200, 155, 60, 0.6);
}

/* Texto placeholder mais elegante */
.campo-login::placeholder {
    color: #555;
    font-style: italic;
}

/* Label temático do cadastro */
.label-rpg {
    display: block;
    text-align: left;
    margin-bottom: 5px;
    color: #C89B3C;
    font-weight: bold;
    font-size: 14px;
}

/* Select com tema RPG */
select.campo-login {
    appearance: none;
    cursor: pointer;
}

select.campo-login option {
    background: #010a13;
    color: #f0e6d3;
}