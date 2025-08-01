<?php
//sambung ke pangkalan data
require('config.php');
//semak sama ada data dengan noAhli telah dihantar
if (isset($_POST['email'])) {
	
	//pembolehubah untuk memegang data yang dihantar																
	$email = $_POST['email'];
	$password = $_POST['password'];
	$category = $_POST['category'];
	
//tambah rekod baru ke dalam table
$sql = "INSERT INTO login (email, password, category)
		VALUES ('$email', '$password', '$category')";

//melaksanakan pertanyaan sql dengan sambungan ke pangkalan data
$hasil = mysqli_query($con, $sql);

//papar mesej popup berjaya atau gagal simpan rekod baru
	if ($hasil) {
		echo "<script>alert('Registered has been successfully');
		window.location = 'login.php'</script>";
	}
	else {
		echo "<script>alert('Registered failed');
		window.location = 'register.php'</script>";
	}
}
?>

<!--HTML bermula-->
<html>
<center><br><br>
<head>
	<h2>Pendaftaran Ahli</h2>

	<!--kekemasan CSS-->
	<style>
		/* Style the footer */
		.footer {
  		padding: 10px;
  		text-align: center;
		}
	body 
       {
          background-image: url("mrk.jpg");
          background-repeat: no-repeat;
          background-size: 100% 430px;
      }
	</style>
</head>

<body>
<!--papar borang pendataran-->
<form method ="POST">
	<label>Email</label>
	<input type = "text" name = "email" placeholder = "email" required autofocus><br>

	<label>Katalaluan</label>
	<input type = "password" name = "password" id = "password" placeholder = "password" required><br>


	<label>Kategori</label>
	<select name = "category" id = "category" required><br>
		<option value="">--Pilih--</option>
		<option value = "supervisor">Supervisor</option>
		<option value = "pic">PIC Contractor</option>
	</select><br><br>

	<button type = "submit">Daftar</button><br><br>

	

</form>
</body>
</center>
</html>