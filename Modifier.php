<?php
declare(strict_types=1);

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/security.php';

app_require_login();
$targetCin = (string) $_SESSION['cin'];

if (isset($_GET['mod']) && !hash_equals($targetCin, (string) $_GET['mod'])) {
    http_response_code(403);
    exit('You can only edit your own profile.');
}

$profileQuery = $cnloccar->prepare(
    'SELECT PHOTO_PERSONNE, PASSWORD_PERSONNE FROM PERSONNE WHERE CIN_PERSONNE = ? LIMIT 1'
);
$profileQuery->bind_param('s', $targetCin);
$profileQuery->execute();
$currentProfile = $profileQuery->get_result()->fetch_assoc();
$profileQuery->close();

if (!is_array($currentProfile)) {
    http_response_code(404);
    exit('Profile not found.');
}

$formMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btmod'])) {
    if (!app_verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $formMessage = 'Your form expired. Please try again.';
    } else {
        $newImage = null;

        try {
            $name = trim((string) ($_POST['TXTNOM'] ?? ''));
            $firstName = trim((string) ($_POST['TXTPRENOM'] ?? ''));
            $salaryInput = (string) ($_POST['TXTSALAIRE'] ?? '');
            $work = trim((string) ($_POST['TXTTRAVAIL'] ?? ''));
            $city = trim((string) ($_POST['TXTVILLE'] ?? ''));
            $email = trim((string) ($_POST['TXTGMAIL'] ?? ''));
            $status = trim((string) ($_POST['TXTSTATUT'] ?? ''));
            $birthPlace = trim((string) ($_POST['TXTLIEU'] ?? ''));
            $birthDate = trim((string) ($_POST['TXTDATE'] ?? ''));
            $phone = trim((string) ($_POST['TXTTEL'] ?? ''));
            $balanceInput = (string) ($_POST['TXTCOMPTE'] ?? '');
            $address = trim((string) ($_POST['TXTADRESSE'] ?? ''));
            $newPassword = (string) ($_POST['TXTPASSWORD'] ?? '');

            if ($name === '' || $firstName === '' || $work === '' || $city === ''
                || $status === '' || $birthPlace === '' || $phone === '' || $address === '') {
                throw new InvalidArgumentException('Complete all required fields.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Enter a valid email address.');
            }

            $salary = filter_var($salaryInput, FILTER_VALIDATE_FLOAT);
            $balance = filter_var($balanceInput, FILTER_VALIDATE_FLOAT);
            if ($salary === false || $balance === false || $salary < 0 || $balance < 0) {
                throw new InvalidArgumentException('Salary and account balance must be valid non-negative numbers.');
            }

            $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            if (!$dateObject || $dateObject->format('Y-m-d') !== $birthDate) {
                throw new InvalidArgumentException('Enter a valid date of birth.');
            }

            $passwordHash = (string) $currentProfile['PASSWORD_PERSONNE'];
            if ($newPassword !== '') {
                if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
                    throw new InvalidArgumentException('Use a password between 12 and 72 bytes.');
                }
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new RuntimeException('Password hashing failed.');
                }
            }

            $photoPath = (string) $currentProfile['PHOTO_PERSONNE'];
            $uploadError = (int) ($_FILES['txtphoto']['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                $newImage = app_store_profile_image($_FILES['txtphoto']);
                $photoPath = $newImage;
            }

            $statement = $cnloccar->prepare(
                'UPDATE PERSONNE
                 SET NOM_PERSONNE = ?, PRENOM_PERSONNE = ?, PHOTO_PERSONNE = ?,
                     TRAVAIL_PERSONNE = ?, SALAIRE_PERSONNE = ?, VILLE_PERSONNE = ?,
                     GMAIL_PERSONNE = ?, STATUT_PERSONNE = ?, LIEU_NAISSANCE = ?,
                     DATE_NAISSANCE = ?, TEL_PERSONNE = ?, COMPTE_FINANCIER = ?,
                     ADRESSE_PERSONNE = ?, PASSWORD_PERSONNE = ?
                 WHERE CIN_PERSONNE = ?'
            );
            $statement->bind_param(
                'ssssdssssssdsss',
                $name, $firstName, $photoPath, $work, $salary, $city, $email,
                $status, $birthPlace, $birthDate, $phone, $balance, $address,
                $passwordHash, $targetCin
            );
            $statement->execute();
            $statement->close();

            $formMessage = 'Profile updated successfully.';
            $currentProfile['PHOTO_PERSONNE'] = $photoPath;
            $currentProfile['PASSWORD_PERSONNE'] = $passwordHash;
        } catch (InvalidArgumentException $exception) {
            if (is_string($newImage)) {
                @unlink(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $newImage));
            }
            $formMessage = $exception->getMessage();
        } catch (Throwable $exception) {
            if (is_string($newImage)) {
                @unlink(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $newImage));
            }
            error_log('Profile update failed: ' . $exception->getMessage());
            $formMessage = 'Profile update failed. Check the fields and try again.';
        }
    }
}
?>
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<link rel="stylesheet" href="loccar_style.css" type="text/css"/>
<title>Modifier</title>
	<style>
		body {  
             color: #2b2c48;  
             font-family: "Jost", sans-serif;  
             background-image: url('https://media.istockphoto.com/photos/abstract-blurry-background-with-smoke-3d-render-picture-id1169375665?k=6&m=1169375665&s=170667a&w=0&h=QtQO65vVWDJbFTuPZIknaD0glFi3QE_m0a2wNrrMR0Q=');  
             background-repeat: no-repeat;  
             background-size: cover;  
             background-position: center;  
             background-attachment: fixed;  
             min-height: 100vh;  
             display: flex;  
             flex-wrap: wrap;
		     }  
		table{
			margin-left: 100px;
			margin-right: 100px;
			width: 90%;

		}
		.instgrame{
			width: 45px;
			height: 40px;
			border-radius: 20px;
		}
		#contrainer{
	    width: 80%;
	    margin: 0 auto;
	    margin-top: 10%;}
	
	</style>
</head>
<body>
	<div id="conteur">
	<header>
    <div id="f">
    	<a href="index.php"><div class="P1"></br><b>Menu</b></div></a>
        <div class="P2"></div>
    	<a href="About.php"><div class="P3"></br><b>About</b></div></a>
        <div class="P4"></div>
    	<a href="Services.php"><div class="P5"></br><b>Services</b></div></a>
        <div class="P6"></div>
    	<a href="Projects.php"><div class="P7"></br><b>Projects</b></div></a>
        <div class="P8"></div>
    	<a href="Clients.php"><div class="P9"></br><b>Clients</b></div></a>
        <div class="P10"></div>
    	<a href="Contacts.php"><div class="P11"></br><b>Contacts</b></div></a>
    </div>
	</header>
</div><br>
	<div id="contrainer">
	<form name="formUpdate" method="post" action="Modifier.php" class="formulaire" enctype="multipart/form-data">
		<input type="hidden" name="csrf_token" value="<?= app_escape(app_csrf_token()) ?>">
		<h2 align="center"><b>Mettre a Jour Des Informations...</b></h2>
		<label style="margin: 30px 80px 40px 40px;"><b>NOM:</b></label>
		<input type="text" name="TXTNOM" class="zonetext" placeholder="Entrer Le NOM ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 30%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 50px 40px 40px;"><b>PRENOM  : </b></label>
		<input type="text" name="TXTPRENOM" class="zonetext" placeholder="Entrer Le PRENOM ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 30%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 60px 40px 20px;"><b>CIN:</b></label>
		<input type="text" name="TXTCIN" class="zonetext" value="<?= app_escape($targetCin) ?>" readonly style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 10%;text-align: center;border-radius: 10px;">
		<label style="margin: 30px 60px 40px 60px;"><b>SALAIRE  : </b></label>
		<input type="numbre" name="TXTSALAIRE" class="zonetext" placeholder="Entrer Le SALAIRE EN DH ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 15%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 50px 40px 20px;"><b>TRAVAIL  : </b></label>
		<input type="text" name="TXTTRAVAIL" class="zonetext" placeholder="Entrer Le TRAVAIL ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 20%;text-align: center;border-radius: 10px;">
		<label style="margin: 30px 60px 40px 30px;"><b>VILLE  : </b></label>
		<input type="text" name="TXTVILLE" class="zonetext" placeholder="Entrer La VILLE ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 15%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 100px 40px 20px;"><b>GMAIL:</b></label>
		<input type="text" name="TXTGMAIL" class="zonetext" placeholder="Entrer Le GMAIL ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 40%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 100px 40px 20px;"><b>PASSWORD:</b></label>
		<input type="password" name="TXTPASSWORD" class="zonetext" placeholder="Entrer Le PASSWORD  ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 40%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 20px 10px 40px 5px;"><b>STATUT PERSONNEL  : </b></label>
		<input type="text" name="TXTSTATUT" class="zonetext" placeholder="Entrer Le STATUT PERSONNEL ici ..." style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 11%;text-align: center;border-radius: 10px;">&nbsp;
		<label style="margin: 20px 10px 40px 5px;"><b>LIEU DE NAISSANCE  : </b></label>
		<input type="text" name="TXTLIEU" class="zonetext" placeholder="Entrer Le LIEU ici ..." style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 12%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 100px 40px 20px;"><b>DATE DE NAISSANCE  : </b></label>
		<input type="date" name="TXTDATE" class="zonetext"  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 20%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 20px 10px 40px 5px;"><b>TEL PERSONNEL  : </b></label>
		<input type="text" name="TXTTEL" class="zonetext" placeholder="Entrer Le TEL ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 15%;text-align: center;border-radius: 10px;">&nbsp;
		<label style="margin: 20px 10px 40px 5px;"><b>COMPTE FINANCIER  : </b></label>
		<input type="nombre" name="TXTCOMPTE" class="zonetext" placeholder="Entrer Le COMPTE EN DH ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 15%;text-align: center;border-radius: 10px;"><br><br>
		<label style="margin: 30px 30px 30px 20px;"><b>ADRESSE PERSONNEL  : </b></label>
		<input type="gmail" name="TXTADRESSE" class="zonetext" placeholder="Entrer Le ADRESSE ici ..."  style="margin: 20px;background-color:white;color: #003;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 55%;text-align: center;border-radius: 10px;"><br>
		<label><b>PHOTO : </b></label>
		<input type="file" style="margin: 20px;background-color:white;color: #514F4F;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 50%;" name="txtphoto" placeholder="Choisir une PHOTO (facultatif) ...">
		<input type="submit" style="background-color:#514F4F;color: white;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 50%; font-weight: bold;" name="btmod" value="Mettre a Jour">
		<p><a href="accuiel.php" style="background-color:#514F4F;color: white;padding: 14px 20px;margin: 8px 0 ;border: none;cursor: pointer;width: 50%; font-weight: bold;"> Tableau de Bord </a></p>
		<label style="text-align: center;color: #360001;"></label>
		<?= app_escape($formMessage) ?>
	</form>
	
	</div>
	
<footer>
	<table cellpadding="0" cellspacing="0" width="100%"> 
	<tbody>
		<tr> 
			<td class="td2"> 
				<ul type="none"> 
					<li style="align-content: center;font-size: 24px;"><a href="index.php" target="_blank" rel="noopener">Tv</a></li>
					<li style="align-content: center;font-size: 24px;"><a href="index.php">Photo</a></li>
					<li style="align-content: center;font-size: 24px;"><a href="index.php" target="_blank" rel="noopener">Forums</a></li>
				</ul> 
			</td>
			<td class="td3"> 
				<ul type="none"> 
					<li><a href="https://mail.google.com"/><img src="IMAGES/email.png" class="instgrame"></a></li>
					<li><a href="https://web.twitter.com/"><img src="IMAGES/twitter.png" class="instgrame"></a></li>
					<li><a href="https://web.youtube.com/"><img src="IMAGES/youtube.png" class="instgrame"></a></li>
				</ul> 
			</td>
			<td class="td4"> 
				<ul type="none"> 
					<li><a href="https://web.instagram.com/"><img src="IMAGES/instagram.png" class="instgrame"></a></li>
					<li><a href="https://web.facebook.com/"><img src="IMAGES/facebook.png" class="instgrame"></a></li>
					<li><a href="https://www.whatsapp.com/"><img src="IMAGES/whatsapp.png" class="instgrame"></a></li>
				</ul> 
			</td>
			<td class="td5"> 
				<ul type="none"> 
					<li style="align-content: center;font-size: 24px;"><a href="index.php">Politique d'utilisation</a></li>
					<li style="align-content: center;font-size: 24px;"><a href="index.php">Contactez-nous</a></li>
					<li style="align-content: center;font-size: 24px;"><a href="index.php">faites de la publicité avec nous</a></li>
				</ul>
			</td>
		</tr>
	</tbody>
</table>
</footer>
</body>
</html>