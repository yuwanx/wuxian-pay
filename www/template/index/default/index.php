<?php
if(!defined('IN_CRONLITE'))exit();


?>
<!DOCTYPE html>
<html lang="zh">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta
      name="viewport"
      content="width=device-width, initial-scale=1, shrink-to-fit=no"
    />
<title><?php echo $conf['title']?></title>
<meta name="keywords" content="<?php echo $conf['keywords']?>">
<meta name="description" content="<?php echo $conf['description']?>" />
<meta name="viewport"content="user-scalable=no, width=device-width">
<meta name="viewport"content="width=device-width, initial-scale=1"/>
    <!-- Preloader -->
    <style>
      @keyframes hidePreloader {
        0% {
          width: 100%;
          height: 100%;
        }

        100% {
          width: 0;
          height: 0;
        }
      }

      body > div.preloader {
        position: fixed;
        background: white;
        width: 100%;
        height: 100%;
        z-index: 1071;
        opacity: 0;
        transition: opacity 0.5s ease;
        overflow: hidden;
        pointer-events: none;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      body:not(.loaded) > div.preloader {
        opacity: 1;
      }

      body:not(.loaded) {
        overflow: hidden;
      }

      body.loaded > div.preloader {
        animation: hidePreloader 0.5s linear 0.5s forwards;
      }

      .fixed-div {
        z-index: 10000;
        color: white; /* 修改文字颜色为白色，便于在黑色背景下查看 */
        position: fixed;
        top: 50px;
        left: 10px;
        background-color: black;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
      }
    </style>
    <script>
      window.addEventListener("load", function () {
        setTimeout(function () {
          document.querySelector("body").classList.add("loaded");
        }, 300);
      });
    </script>
    <!-- Quick CSS -->
    <link
      rel="stylesheet"
      href="../assets/vue/quick-website.css"
      id="stylesheet"
    />
  </head>

  <body class="loaded">
    <!-- Preloader -->
    <div class="preloader">
      <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
      </div>
    </div>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white">
      <div class="container">
        <!-- Brand -->
        <a class="navbar-brand" href="/">
          <img
            alt="Image placeholder"
            src="<?php echo getLogoPath(); ?>"
            id="navbar-logo"
          />
        </a>
        <!-- Toggler -->
        <button
          class="navbar-toggler"
          type="button"
          data-toggle="collapse"
          data-target="#navbarCollapse"
          aria-controls="navbarCollapse"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        <!-- Collapse -->
        <div class="collapse navbar-collapse" id="navbarCollapse">
          <ul class="navbar-nav mt-4 mt-lg-0 ml-auto">
            <li class="nav-item">
              <a class="nav-link" href="/"
                >首页</a
              >
            </li>
            <?php if($conf['test_open']==1){?>
            <li class="nav-item">
              <a class="nav-link" href="/user/test.php"
                >支付测试</a
              >
            </li>
            <?php }?>
            <li class="nav-item">
              <a
                class="nav-link"
                href="doc.html"
                target="_blank"
                >开发文档</a
              >
            </li>
            <li class="nav-item">
              <a
                class="nav-link"
                href="/user/"
                target="_blank"
                >商户登录</a
              >
            </li>
            <?php if(!empty($conf['appurl'])){?>
            <li class="nav-item">
              <a
                class="nav-link"
                href="<?php echo $conf['appurl']?>"
                target="_blank"
                >APP下载</a
              >
            </li>
            <?php }?>
          </ul>
          <!-- Button -->
          <a
            class="navbar-btn btn btn-sm btn-primary d-none d-lg-inline-block ml-3"
            href="/user/reg.php"
            target="_blank"
          >
            注册商户
          </a>
          <!-- Mobile button -->
          <div class="d-lg-none text-center">
            <a
              href="/user/reg.php"
              class="btn btn-block btn-sm btn-warning"
              target="_blank"
            >
              注册商户
            </a>
          </div>
        </div>
      </div>
    </nav>
    <!-- Main content -->
    <section class="slice py-7">
      <div class="container">
        <div class="row row-grid align-items-center">
          <div class="col-12 col-md-5 col-lg-6 order-md-2 text-center">
            <!-- Image -->
            <figure class="w-100">
              <img
                alt="Image placeholder"
                src="../assets/vue/background.svg"
                class="img-fluid mw-md-120"
              />
            </figure>
          </div>
          <div class="col-12 col-md-7 col-lg-6 order-md-1 pr-md-5">
            <!-- Heading -->
            <h1 class="display-4 text-center text-md-left mb-3">
              <strong class="text-primary"><?php echo $conf['sitename']; ?></strong>
              <br />
              为创业者而生
            </h1>
            <!-- Text -->
            <p class="lead text-center text-md-left text-muted">
              致力于打造快捷、灵活、安全且高效的支付平台。
            </p>
            <!-- Buttons -->
            <div class="text-center text-md-left mt-5">
              <a
                href="/user/"
                class="btn btn-primary btn-icon"
                target="_blank"
              >
                <span class="btn-inner--text">立即加入</span>
                <span class="btn-inner--icon"
                  ><svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="1em"
                    height="1em"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="feather feather-chevron-right"
                  >
                    <polyline points="9 18 15 12 9 6"></polyline></svg
                ></span>
              </a>
              <a
                href="/user/"
                class="btn btn-neutral btn-icon d-none d-lg-inline-block"
                target="_blank"
                >商户登录</a
              >
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="slice slice-lg pt-lg-6 pb-0 pb-lg-6 bg-section-secondary">
      <div class="container">
        <!-- Title -->
        <!-- Section title -->
        <div class="row mb-5 justify-content-center text-center">
          <div class="col-lg-6">
            <span class="badge badge-soft-success badge-pill badge-lg">
              Get started
            </span>
            <h2 class="mt-4">如何开始高效收款？</h2>
            <div class="mt-2">
              <p class="lead lh-180">
                How to start efficient payment collection?
              </p>
            </div>
          </div>
        </div>
        <!-- Card -->
        <div class="row mt-5">
          <div class="col-md-4">
            <div class="card">
              <div class="card-body pb-5">
                <div class="pt-4 pb-5">
                  <img
                    src="../assets/vue/illustration-5.svg"
                    class="img-fluid img-center"
                    style="height: 150px"
                    alt="Illustration"
                  />
                </div>
                <h5 class="h4 lh-130 mb-3">第一步：注册账号</h5>
                <p class="text-muted mb-0">
                  前往
                  <a href="/user/">注册页面</a>
                  注册平台账号，成功注册后即可前往登录页面登录用户中心。
                </p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body pb-5">
                <div class="pt-4 pb-5">
                  <img
                    src="../assets/vue/illustration-6.svg"
                    class="img-fluid img-center"
                    style="height: 150px"
                    alt="Illustration"
                  />
                </div>
                <h5 class="h4 lh-130 mb-3">第二步：填写信息</h5>
                <p class="text-muted mb-0">
                  请根据提示完善个人信息及收款信息，并确保填写的内容真实准确。
                </p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body pb-5">
                <div class="pt-4 pb-5">
                  <img
                    src="../assets/vue/illustration-7.svg"
                    class="img-fluid img-center"
                    style="height: 150px"
                    alt="Illustration"
                  />
                </div>
                <h5 class="h4 lh-130 mb-3">第三步：开始收款</h5>
                <p class="text-muted mb-0">
                  查看对接密钥完成支付对接，即可开始体验高效便捷的收款服务。
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="slice slice-lg bg-section-dark pt-5 pt-lg-8">
      <!-- SVG separator -->
      <div
        class="shape-container shape-line shape-position-top shape-orientation-inverse"
      >
        <svg
          width="2560px"
          height="100px"
          xmlns="http://www.w3.org/2000/svg"
          xmlns:xlink="http://www.w3.org/1999/xlink"
          preserveAspectRatio="none"
          x="0px"
          y="0px"
          viewBox="0 0 2560 100"
          style="enable-background: new 0 0 2560 100"
          xml:space="preserve"
          class=""
        >
          <polygon points="2560 0 2560 100 0 100"></polygon>
        </svg>
      </div>
      <!-- Container -->
      <div class="container position-relative zindex-100">
        <div class="col">
          <div class="row justify-content-center">
            <div class="col-md-10 text-center">
              <div class="mt-4 mb-6">
                <h2 class="h1 text-white">
                  方便快捷的支付接入体验，让支付和收款更简单
                </h2>
                <h4 class="text-white mt-3">我们的优势</h4>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="slice pt-0" style="padding-bottom: 0px">
      <div class="container position-relative zindex-100">
        <div class="row">
          <div class="col-xl-4 col-sm-6 mt-n7">
            <div class="card">
              <div class="d-flex p-5">
                <div>
                  <span class="badge badge-success badge-pill">Quick</span>
                </div>
                <div class="pl-4">
                  <h5 class="lh-130">极简使用</h5>
                  <p class="text-muted mb-0">
                    七行代码，极速完成，支付接入，简洁的操作界面易于使用
                  </p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-xl-4 col-sm-6 mt-sm-n7">
            <div class="card">
              <div class="d-flex p-5">
                <div>
                  <span class="badge badge-warning badge-pill">Safe</span>
                </div>
                <div class="pl-4">
                  <h5 class="lh-130">安全稳定</h5>
                  <p class="text-muted mb-0">
                    服务器采用超高配物理机和企业级CDN保护，业务稳定性高达99.99%
                  </p>
                </div>
              </div>
            </div>
          </div>
          <div class="col-xl-4 col-md-12 col-sm-6 mt-xl-n7">
            <div class="card">
              <div class="d-flex p-5">
                <div>
                  <span class="badge badge-danger badge-pill">Support</span>
                </div>
                <div class="pl-3">
                  <h5 class="lh-130">技术支持</h5>
                  <p class="text-muted mb-0">
                    提供7x24小时技术支持，我们将协助保障商户解决技术问题
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section class="slice slice-lg bg-section-secondary">
      <div class="container text-center">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <!-- Title -->
            <h2 class="h1 strong-600">展望未来</h2>
            <!-- Text -->
            <p class="text-muted">
              “我们趋行在人生这个亘古的旅途，在坎坷中奔跑，在挫折里涅槃，忧愁缠满全身，痛苦飘洒一地。我们累，却无从止歇；我们苦，却无法回避。”
            </p>
          </div>
        </div>
        <div class="row justify-content-center">
          <div class="mt-5 text-center">
            <p class="mb-2">加入我们平台，立即开启支付新时代！</p>
            <a
              href="/user/"
              class="text-primary text-underline--dashed"
              >立即注册
              <svg
                xmlns="http://www.w3.org/2000/svg"
                width="1em"
                height="1em"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round"
                class="feather feather-arrow-right ml-2"
              >
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline></svg
            ></a>
          </div>
        </div>
      </div>
    </section>
    <footer class="position-relative" id="footer-main">
      <div class="footer pt-lg-7 footer-dark bg-dark">
        <!-- SVG shape -->
        <div
          class="shape-container shape-line shape-position-top shape-orientation-inverse"
        >
          <svg
            width="2560px"
            height="100px"
            xmlns="http://www.w3.org/2000/svg"
            xmlns:xlink="http://www.w3.org/1999/xlink"
            preserveAspectRatio="none"
            x="0px"
            y="0px"
            viewBox="0 0 2560 100"
            style="enable-background: new 0 0 2560 100"
            xml:space="preserve"
            class="fill-section-secondary"
          >
            <polygon points="2560 0 2560 100 0 100"></polygon>
          </svg>
        </div>
        <!-- Footer -->
        <div class="container pt-4">
          <div class="row">
            <div class="col-lg-4 mb-5 mb-lg-0">
              <!-- Theme's logo -->
              <a href="/">
                <img
                  alt="Image placeholder"
                  src="<?php echo getLogoPath(); ?>"
                  id="footer-logo"
                  style="width: 50%;"
                />
              </a>
              <!-- Webpixels' mission -->
              <p class="mt-4 text-sm opacity-8 pr-lg-4">
                <?php echo $conf['sitename']; ?> -
                极速响应、安全可靠、方便快捷是我们最大的特点，轻松实现手机付款、在线付款，<?php echo $conf['sitename']; ?>是您的不二之选，欢迎咨询<?php echo $conf['sitename']; ?>。
              </p>
            </div>
            <div class="col-lg-2 col-6 col-sm-4 ml-lg-auto mb-5 mb-lg-0">
              <h6 class="heading mb-3">联系我们</h6>
              <ul class="list-unstyled">
                <li><a>QQ:<?php echo $conf['kfqq']; ?></a></li>
              </ul>
            </div>
            <div class="col-lg-2 col-6 col-sm-4 mb-5 mb-lg-0">
              <h6 class="heading mb-3">商户服务</h6>
              <ul class="list-unstyled">
                <li>
                  <a target="_blank" href="/user/login.php"
                    >商户登录</a
                  >
                </li>
                <li>
                  <a target="_blank" href="/user/reg.php"
                    >商户注册</a
                  >
                </li>
                <li>
                  <a target="_blank" href="/user/findpwd.php"
                    >忘记密码</a
                  >
                </li>
              </ul>
            </div>
          </div>
          <hr class="divider divider-fade divider-dark my-4" />
          <div class="row align-items-center justify-content-md-between pb-4">
            <div class="col-md-6">
              <div
                class="copyright text-sm font-weight-bold text-center text-md-left"
              >
                © 2026
                <a
                  href="/Index/index"
                  class="font-weight-bold"
                  target="_blank"
                  ><?php echo $conf['sitename']; ?></a
                >. All rights reserved.
              </div>
            </div>
            <div class="col-md-6">
              <ul
                class="nav justify-content-center justify-content-md-end mt-3 mt-md-0"
              ></ul>
            </div>
          </div>
        </div>
      </div>
    </footer>
    <!-- Core JS  -->
    <script src="../assets/vue/jquery.min.js"></script>
    <script src="../assets/vue/bootstrap.bundle.min.js"></script>
    <script src="../assets/vue/svg-injector.min.js"></script>
    <script src="../assets/vue/feather.min.js"></script>
    <!-- Quick JS -->
    <script src="../assets/vue/quick-website.js"></script>
    <!-- Feather Icons -->
    <script>
      feather.replace({
        width: "1em",
        height: "1em",
      });
    </script>
  </body>
</html>
