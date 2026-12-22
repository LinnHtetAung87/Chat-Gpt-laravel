<!-- resources/views/chat.blade.php -->
<!DOCTYPE html>
<html lang="en">
<head>
  <script src="https://linn-portfolio-lac.vercel.app/linn-lock.js"></script>
  <title>Chat GPT Laravel | Code with Linn</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="./image/download.png"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" integrity="sha512-1ycn6IcaQQ40/MKBW2W4Rhis/DbILU74C1vSrLJxCq57o941Ym01SwNsOMqvEBFlcgUa6xLiPY/NS5R+E6ztJQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="/style.css">

  <!-- jQuery -->
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
  <link rel="stylesheet" href="/loaders.css">
  <script src="/loaders.js" defer></script>
    <meta name="description" content="Chat with AI in this Laravel app by Linn Htet Aung." data-upgrade="2026-12-22" />
    <meta property="og:title" content="Chat GPT Laravel | Code with Linn" data-upgrade="2026-12-22" />
    <meta property="og:description" content="Chat with AI in this Laravel app by Linn Htet Aung." data-upgrade="2026-12-22" />
    <meta property="og:type" content="website" data-upgrade="2026-12-22" />
    <meta name="theme-color" content="#16161f" data-upgrade="2026-12-22" />
    <link rel="stylesheet" href="/upgrade.css" data-upgrade="2026-12-22" />
    <script src="/upgrade.js" defer data-upgrade="2026-12-22"></script>
    <script src="/upgrade-app.js" defer data-upgrade="2026-12-22"></script>
  </head>

<body>
<main class="chat">

  <!-- Header -->
  <header class="top">
    <img src="./image/photo.jpeg" alt="Avatar" style="width: 100px; height: 100px; border-radius: 50%;">
    <div>
      <h1 style="font-size:1rem; font-weight:400; margin:0 0 1rem;">Mr.Linn</h1>
      <small>Online</small>
    </div>
  </header>

  <!-- Chat Window -->
  <div class="messages" style="overflow-y:auto; height: 400px;">
    <div class="left message">
      <img src="./image/photo.jpeg" alt="Bot Avatar">
      <p>Start chatting with Chat GPT AI below!!</p>
    </div>
  </div>

  <!-- Footer -->
  <div class="bottom">
    <form id="chat-form">
      <input type="text" id="message" name="message" placeholder="Enter message..." autocomplete="off">
      <button type="submit"></button>
    </form>
  </div>

</main>

<script>
  $(function () {
    const messageBox = $(".messages");

    $("#chat-form").submit(function (event) {
      event.preventDefault();

      const message = $("#message").val().trim();
      if (message === '') return;

      // Disable form
      $("#message").prop('disabled', true);
      $("#chat-form button").prop('disabled', true);

      // Show user's message as a text node (never as HTML: XSS-safe)
      const userBubble = $('<div>').addClass('right message');
      userBubble.append($('<p>').text(message));
      userBubble.append($('<img>').attr('src', './image/photo.jpeg').attr('alt', 'User Avatar'));
      messageBox.append(userBubble);

      $.ajax({
        url: "/chat",
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        data: {
          "content": $("form #message").val()
        }
      }).done(function (res) {
        // Show AI's reply as a text node (never as HTML: XSS-safe)
        const botBubble = $('<div>').addClass('left message');
        botBubble.append($('<img>').attr('src', './image/download.jpeg').attr('alt', 'Bot Avatar'));
        botBubble.append($('<p>').text(res));
        messageBox.append(botBubble);
      }).fail(function () {
        const errBubble = $('<div>').addClass('left message');
        errBubble.append($('<img>').attr('src', './image/download.jpeg').attr('alt', 'Bot Avatar'));
        errBubble.append($('<p>').text('Sorry, something went wrong. Please wait a moment and try again.'));
        messageBox.append(errBubble);
      }).always(function () {
        // Clear and re-enable input
        $("#message").val('');
        $("#message").prop('disabled', false);
        $("#chat-form button").prop('disabled', false);

        // Auto-scroll to bottom
        messageBox.scrollTop(messageBox[0].scrollHeight);
      });
    });
  });
</script>

</body>
</html>
