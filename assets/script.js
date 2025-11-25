/* assets/script.js - central JS for frontend */
const API = "/evento-app/api"; // ajuste se necessário

/* ----------------- HELPERS ----------------- */
function getToken(){ return localStorage.getItem("token"); }
function setAuth(token, user){ localStorage.setItem("token", token); localStorage.setItem("user_id", user?.id || ""); }
function logoutAndRedirect(){ localStorage.removeItem("token"); localStorage.removeItem("user_id"); window.location.href = "login.html"; }
async function apiPost(path, body = {}, useAuth = false){
  const headers = {"Content-Type":"application/json"};
  if(useAuth){
    const t = getToken();
    if(!t) throw new Error("No token");
    headers["Authorization"] = "Bearer " + t;
  }
  const res = await fetch(`${API}${path}`, { method: "POST", headers, body: JSON.stringify(body) });
  return res.json();
}
async function apiGet(path, useAuth = false){
  const headers = {"Accept":"application/json"};
  if(useAuth){ const t = getToken(); if(!t) throw new Error("No token"); headers["Authorization"]="Bearer "+t; }
  const res = await fetch(`${API}${path}`, { headers });
  return res.json();
}

/* ----------------- AUTH ----------------- */
async function registrar() {

  const name  = document.querySelector("#reg_name").value;
  const email = document.querySelector("#reg_email").value;
  const pass  = document.querySelector("#reg_password").value;

  // 1️⃣ Cria usuário no SUPABASE
  const signup = await fetch(`${API}/auth/register.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
          email: email,
          password: pass,
          full_name: name
      })
  });

  const supa = await signup.json();

  if (supa.error || !supa.id) {
      alert("Erro Supabase: " + JSON.stringify(supa));
      return;
  }

  // 2️⃣ SALVA NO MYSQL (signup.php)
  const save = await fetch(`${API}/auth/signup.php`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
          id: supa.id,
          name: name,
          email: email
      })
  });

  const resultado = await save.json();

  if (resultado.error) {
      alert("Erro ao salvar no MySQL: " + JSON.stringify(resultado));
      return;
  }

  alert("Conta criada com sucesso!");
  window.location.href = "login.html";
}



async function logar(){
  const email = document.querySelector("#login_email").value;
  const senha = document.querySelector("#login_password").value;
  const res = await fetch(`${API}/auth/login.php`, {
    method:"POST", headers:{"Content-Type":"application/json"}, body: JSON.stringify({email, password: senha})
  });
  const json = await res.json();
  if(!res.ok){ alert(json.error || "Erro no login"); return; }
  // supabase token response usually contains access_token and user object
  setAuth(json.access_token, json.user || {});
  window.location.href = "eventos.html";
}

/* ----------------- USER: EVENTOS ----------------- */
async function carregarEventos(){
  const container = document.querySelector("#eventos");
  if(!container) return;
  const data = await apiGet("/eventos/listar.php");
  container.innerHTML = "";
  if(!Array.isArray(data)) return container.innerHTML = "<p>Erro ao carregar</p>";
  data.forEach(ev=>{
    container.innerHTML += `
      <div class="event card">
        <h3>${ev.title || ev.titulo}</h3>
        <p>${ev.description || ev.descricao || ""}</p>
        <div class="meta">
          <div class="badge">${ev.start_at || ev.data_evento || ''} ${ev.start_at? '' : ev.horario || ''}</div>
          <div class="badge">${(ev.capacity || ev.vagas_total)||0} vagas</div>
          <div style="margin-left:auto">
            <button class="primary" onclick="inscrever(${ev.id || ev.id})">Inscrever</button>
          </div>
        </div>
      </div>`;
  });
}

async function inscrever(evento_id){
  const user_id = localStorage.getItem("user_id");
  if(!user_id){ alert("Faça login"); window.location.href="login.html"; return; }
  const res = await fetch(`${API}/eventos/inscrever.php`, {
    method:"POST", headers:{"Content-Type":"application/json","Authorization":"Bearer "+getToken()},
    body: JSON.stringify({ user_id, event_id: evento_id })
  });
  const j = await res.json();
  if(j.erro) alert(j.erro); else alert("Inscrição efetuada!");
  carregarEventos();
}

/* ----------------- ADMIN ----------------- */
async function adminLoadEvents(){
  const table = document.querySelector("#admin_table_body");
  if(!table) return;
  const data = await apiGet("/eventos/listar.php");
  table.innerHTML = "";
  (data||[]).forEach(ev=>{
    table.innerHTML += `<tr>
      <td>${ev.id}</td>
      <td>${ev.title||ev.titulo}</td>
      <td>${ev.start_at||ev.data_evento} ${ev.horario||''}</td>
      <td>${ev.capacity||ev.vagas_total}</td>
      <td>
        <button class="ghost" onclick="adminViewInscritos(${ev.id})">Inscritos</button>
        <button class="ghost" onclick="adminDelete(${ev.id})">Excluir</button>
      </td>
    </tr>`;
  });
}

async function adminCreateEvent(){
  const title = document.querySelector("#admin_title").value;
  const start_at = document.querySelector("#admin_date").value;
  const capacity = parseInt(document.querySelector("#admin_capacity").value,10);
  const description = document.querySelector("#admin_description").value;
  const token = getToken();
  if(!token){ alert("Faça login"); window.location.href="login.html"; return; }
  const res = await fetch(`${API}/eventos/criar.php`, {
    method:"POST", headers:{"Content-Type":"application/json","Authorization":"Bearer "+token},
    body: JSON.stringify({ title, start_at, capacity, description })
  });
  const j = await res.json();
  if(j.error) alert(JSON.stringify(j)); else { alert("Evento criado"); adminLoadEvents(); }
}

async function adminDelete(id){
  if(!confirm("Excluir evento?")) return;
  const token = getToken();
  const res = await fetch(`${API}/eventos/deletar.php`, {
    method:"POST", headers:{"Content-Type":"application/json","Authorization":"Bearer "+token},
    body: JSON.stringify({ id })
  });
  const txt = await res.text();
  alert(txt);
  adminLoadEvents();
}

async function adminViewInscritos(event_id){
  const res = await fetch(`${API}/eventos/inscritos.php?event_id=${event_id}`);
  const j = await res.json();
  const list = (j||[]).map(r=>`${r.profiles?.full_name || r.user_id} - ${r.status||r.presenca || ''}`).join("\n");
  alert(list || "Nenhum inscrito");
}

/* ----------------- UI INIT ----------------- */
document.addEventListener("DOMContentLoaded", ()=>{
  if(document.querySelector("#login_form")){
    document.querySelector("#login_form").addEventListener("submit", (e)=>{ e.preventDefault(); logar(); });
  }
  if(document.querySelector("#reg_form")){
    document.querySelector("#reg_form").addEventListener("submit", (e)=>{ e.preventDefault(); registrar(); });
  }
  if(document.querySelector("#eventos")){ carregarEventos(); }
  if(document.querySelector("#admin_table_body")){ adminLoadEvents(); document.querySelector("#admin_form").addEventListener("submit",(e)=>{e.preventDefault(); adminCreateEvent();}); }

  // user-menu logout
  const btn = document.querySelector("#btnLogout");
  if(btn) btn.addEventListener("click", ()=> logoutAndRedirect());
});

