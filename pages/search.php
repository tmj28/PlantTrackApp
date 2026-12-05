<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>search! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body{
      background:#27392f url("/assets/background.png") center/cover fixed no-repeat;
    }
    .note::before,.note::after{display:none}
    .note{
      background:url("/assets/search%20and%20notes.png") center/100% 100% no-repeat;
      border:0;
      padding:2.5rem 2rem 2rem;
      image-rendering:pixelated;
    }
  </style>
</head>
<body>
  <header class="bar">
    <a class="pill" href="/index.php">my plants!</a>
    <span class="pill"><span class="dot"></span>user</span>
  </header>
  <main>
    <h1>search!</h1>
    <div class="toolbar">
      <input type="search" placeholder="search" aria-label="search plants">
    </div>
    <details class="filters">
      <summary>filter by</summary>
      <div class="filter-grid">
        <label>species<select><option value="">any</option></select></label>
        <label>type
          <select>
            <option value="">any</option>
            <option>Water</option>
            <option>Prune</option>
            <option>Both</option>
          </select>
        </label>
        <label>difficulty
          <select>
            <option value="">any</option>
            <option>1</option><option>2</option><option>3</option><option>4</option><option>5</option>
          </select>
        </label>
        <label>location<input type="text"></label>
        <label>days left (up to)<input type="number"></label>
      </div>
    </details>
    <section class="note">
      <div class="tablewrap">
        <table>
          <thead>
            <tr><th>name</th><th>species</th><th>type</th><th>difficulty</th><th>location</th><th>days</th></tr>
          </thead>
          <tbody>
            <tr>
              <td><a href="/pages/plant-info.php">name1</a></td>
              <td>species1</td><td>type1</td><td>diff1</td><td>loc1</td><td>10</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</body>
</html>