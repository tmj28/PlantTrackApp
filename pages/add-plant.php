<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>add a plant! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    /* page background */
    body{
      background:#27392f url("/assets/background.png") center/cover fixed no-repeat;
    }
    /* plant display frame (swap in the real plant <img> inside it later) */
    .frame{
      background:url("/assets/add%20a%20plant%20display%20background.png") center/100% 100% no-repeat;
      border:0;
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
    <h1>add a plant!</h1>
    <div class="scene">
      <form class="stack">
        <label>name:<input type="text" name="name"></label>
        <label>species:
          <select name="species"><option value="">choose a species…</option></select>
        </label>
        <label>type:
          <select name="type">
            <option>Water</option>
            <option>Prune</option>
            <option>Both</option>
          </select>
        </label>
        <label>care difficulty:<input type="text" name="difficulty"></label>
        <label>location acquired:<input type="text" name="location"></label>
        <label>how often should it be cut/watered (days):<input type="number" min="1" name="frequency"></label>
        <label>notes:<textarea name="notes"></textarea></label>
        <div class="actions"><button type="button" class="primary">add your plant!</button></div>
      </form>
      <div class="frame">
        <!-- <img src="/assets/pot-happy.png" alt="Plant pot"> -->
      </div>
    </div>
  </main>
</body>
</html>