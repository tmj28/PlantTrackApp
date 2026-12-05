<?php
require_once __DIR__ . "/../auth/auth.php";
require_once __DIR__ . "/../config/db.php";
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>[name] info! · FloraDB</title>
  <link rel="stylesheet" href="/assets/css/style.css">
  <style>
    body{
      background:#27392f url("/assets/background.png") center/cover fixed no-repeat;
    }
    /* info card. If your art does NOT include the pins, delete the next rule. */
    .note::before,.note::after{display:none}
    .note{
      background:url("/assets/plant%20info%20background.png") center/100% 100% no-repeat;
      border:0;
      padding:2.5rem 2rem 2rem;
      image-rendering:pixelated;
    }
    /* plant display frame: reuses the tan frame art from the add page.
       Change the file name here if the plant info page has its own frame art. */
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
    <h1>[name] info!</h1>
    <div class="scene">
      <div>
        <section class="note">
          <dl>
            <dt>name:</dt><dd>name1</dd>
            <dt>species:</dt><dd>species1</dd>
            <dt>type:</dt><dd>type1</dd>
            <dt>care difficulty:</dt><dd>diff1</dd>
            <dt>location acquired:</dt><dd>loc1</dd>
            <dt>how often should it be cut/watered:</dt><dd>10</dd>
          </dl>
        </section>
        <div class="actions">
          <button type="button" class="primary">water/cut</button>
          <a class="btn primary" href="/pages/edit-plant.php">edit!</a>
          <a class="btn primary" href="/pages/delete-plant.php">delete</a>
        </div>
      </div>
      <div class="frame">
        <!-- <img src="/assets/pot-leafy.png" alt="Plant pot"> -->
      </div>
    </div>
  </main>
</body>
</html>