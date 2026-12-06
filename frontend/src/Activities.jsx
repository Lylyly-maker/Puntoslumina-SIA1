import { useEffect, useState } from "react";
import { api } from "./api";

// Coordinator: add, edit, delete. Student: view only.
// Fields match activities.php: title, description, points, activity_date
const EMPTY = { title: "", description: "", points: "", activity_date: "" };

export default function Activities({ user }) {
const [items, setItems] = useState([]);
const [form, setForm] = useState(EMPTY);
const [editingId, setEditingId] = useState(null);
const [loading, setLoading] = useState(true);
const [error, setError] = useState("");
const isCoordinator = user.role === "coordinator";

async function load() {
try {
setError("");
setItems(await api.getActivities());
} catch (err) {
setError(err.message);
} finally {
setLoading(false);
}
}

useEffect(() => { load(); }, []);

async function handleSubmit(e) {
e.preventDefault();
if (!form.title.trim() || form.points === "" || !form.activity_date) {
setError("Title, points and date are required.");
return;
}
const body = { ...form, points: Number(form.points) };
try {
setError("");
if (editingId) await api.updateActivity(editingId, body);
else await api.addActivity(body);
setForm(EMPTY);
setEditingId(null);
await load(); // refresh the list
} catch (err) {
setError(err.message);
}
}

function startEdit(a) {
setEditingId(a.id);
setForm({
title: a.title,
description: a.description || "",
points: a.points,
activity_date: a.activity_date,
});
}

async function handleDelete(id) {
if (!window.confirm("Delete this activity?")) return;
try {
await api.deleteActivity(id);
await load();
} catch (err) {
setError(err.message);
}
}

return (
<div>
{error && <p className="error">{error}</p>}

{isCoordinator && (
<form className="card" onSubmit={handleSubmit}>
<h2>{editingId ? "Edit activity" : "Add activity"}</h2>
<input placeholder="Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
<input placeholder="Description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
<input type="number" min="0" placeholder="Points" value={form.points} onChange={(e) => setForm({ ...form, points: e.target.value })} />
<input type="date" value={form.activity_date} onChange={(e) => setForm({ ...form, activity_date: e.target.value })} />
<button>{editingId ? "Save changes" : "Add activity"}</button>
{editingId && (
<button type="button" className="secondary" onClick={() => { setEditingId(null); setForm(EMPTY); }}>
Cancel
</button>
)}
</form>
)}

<div className="card">
<h2>Activities</h2>
{loading ? <p>Loading...</p> : items.length === 0 ? <p>No activities yet.</p> : (
<ul>
{items.map((a) => (
<li key={a.id}>
<span>
<strong>{a.title}</strong> ({a.points} pts) {a.activity_date}
<br />
{a.description}
</span>
{isCoordinator && (
<span>
<button className="secondary" onClick={() => startEdit(a)}>Edit</button>
<button className="danger" onClick={() => handleDelete(a.id)}>Delete</button>
</span>
)}
</li>
))}
</ul>
)}
</div>
</div>
);
}