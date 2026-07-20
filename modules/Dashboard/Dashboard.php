<?php
/**
 * Dashboard Program
 *
 * Provides a high-level overview of school stats.
 *
 * @package RosarioSIS
 * @subpackage modules
 */

require_once 'Warehouse.php';
require_once 'ProgramFunctions/Charts.fnc.php';

/**
 * Custom wrapper for ChartjsChart to inject maintainAspectRatio: false
 * to prevent Chart.js from infinitely expanding.
 */
function CustomChart( $type, $data, $title )
{
	$html = ChartjsChart( $type, $data, $title );
	$html = str_replace( 'data-options="{', 'data-options="{&quot;maintainAspectRatio&quot;:false,', $html );
	return $html;
}

// Draw page title
DrawHeader( ProgramTitle() );

// Determine active tab (default: general)
$tab = issetVal( $_REQUEST['tab'], 'general' );

// Define tabs menu
$tabs = [
	[
		'title' => _( 'Resumen General' ),
		'link' => PreparePHP_SELF( $_REQUEST, [], [ 'tab' => 'general' ] ),
	],
	[
		'title' => _( 'Rendimiento Académico' ),
		'link' => PreparePHP_SELF( $_REQUEST, [], [ 'tab' => 'grades' ] ),
	],
	[
		'title' => _( 'Conducta y Disciplina' ),
		'link' => PreparePHP_SELF( $_REQUEST, [], [ 'tab' => 'discipline' ] ),
	]
];

// Finance tab is for Admin only
if ( User( 'PROFILE' ) === 'admin' )
{
	$tabs[] = [
		'title' => _( 'Finanzas' ),
		'link' => PreparePHP_SELF( $_REQUEST, [], [ 'tab' => 'finance' ] ),
	];
}

$_ROSARIO['selected_tab'] = PreparePHP_SELF( $_REQUEST );

// Render tab header
PopTable( 'header', $tabs );

// CSS styling using theme variables for native look and responsive spacing
?>
<style>
.db-grid {
	display: flex;
	flex-wrap: wrap;
	gap: 15px;
	margin-bottom: 20px;
}
.db-card {
	flex: 1;
	min-width: 180px;
	background: var(--postbox-background, #fff);
	border: 1px solid var(--postbox-border-color, #dfdfdf);
	border-left: 5px solid #0074D9;
	border-radius: 4px;
	padding: 15px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.05);
	display: flex;
	flex-direction: column;
	justify-content: center;
}
.db-card.blue { border-left-color: #0074D9; }
.db-card.green { border-left-color: #2ECC40; }
.db-card.orange { border-left-color: #FF851B; }
.db-card.purple { border-left-color: #B10DC9; }

.db-card-title {
	font-size: 11px;
	text-transform: uppercase;
	color: #888;
	margin-bottom: 5px;
	font-weight: bold;
}
.db-card-value {
	font-size: 22px;
	font-weight: bold;
	color: var(--text-color, #333);
}/* Fix overlapping charts and infinite resize loop by overriding width/height on .chart */
.db-chart-container .chart {
	width: 100% !important;
	max-width: 100% !important;
	height: 320px !important;
	position: relative !important;
}
.db-chart-container .chart canvas {
	max-height: 100% !important;
	max-width: 100% !important;
}

.db-chart-row {
	display: flex;
	flex-wrap: wrap;
	gap: 20px;
	margin-bottom: 20px;
}
.db-chart-container {
	flex: 1;
	min-width: 0; /* Crucial to prevent Chart.js infinite resize loops in flexboxes */
	background: var(--postbox-background, #fff);
	border: 1px solid var(--postbox-border-color, #dfdfdf);
	border-radius: 4px;
	padding: 15px;
	box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.db-chart-container.full-width {
	flex: 0 0 100%;
	width: 100%;
	min-width: 0;
}
.db-chart-container.circular-chart {
	max-width: 320px; /* Make circular charts slightly smaller to fit perfectly */
	width: 100%;
	margin: 0 auto;
	flex: none;
	min-width: 0;
}
.db-chart-container.circular-chart .chart {
	height: 280px !important;
}
.db-chart-title {
	font-size: 14px;
	font-weight: bold;
	color: var(--text-color, #333);
	margin-bottom: 15px;
	border-bottom: 1px solid var(--postbox-border-color, #dfdfdf);
	padding-bottom: 5px;
}
.db-table {
	width: 100%;
	border-collapse: collapse;
	margin-top: 10px;
}
.db-table th, .db-table td {
	padding: 8px 12px;
	text-align: left;
	border-bottom: 1px solid var(--postbox-border-color, #dfdfdf);
}
.db-table th {
	font-weight: bold;
	background: var(--table-header-background, #f5f5f5);
}
</style>
<?php

global $DatabaseType;

// Switch logic based on current tab
if ( $tab === 'general' )
{
	// 1. Fetch KPI Metrics
	$students_count = (int) DBGetOne( "SELECT COUNT(DISTINCT student_id) FROM student_enrollment WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$teachers_count = (int) DBGetOne( "SELECT COUNT(staff_id) FROM staff WHERE (current_school_id = '" . UserSchool() . "' OR schools LIKE '%," . UserSchool() . ",%' OR schools = '" . UserSchool() . "') AND profile = 'teacher'" );
	$referrals_count = (int) DBGetOne( "SELECT COUNT(id) FROM discipline_referrals WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$grades_count = (int) DBGetOne( "SELECT COUNT(DISTINCT id) FROM school_gradelevels WHERE school_id = '" . UserSchool() . "'" );

	?>
	<div class="db-grid">
		<div class="db-card blue">
			<div class="db-card-title"><?php echo _( 'Estudiantes Matriculados' ); ?></div>
			<div class="db-card-value"><?php echo $students_count; ?></div>
		</div>
		<div class="db-card green">
			<div class="db-card-title"><?php echo _( 'Docentes Activos' ); ?></div>
			<div class="db-card-value"><?php echo $teachers_count; ?></div>
		</div>
		<div class="db-card orange">
			<div class="db-card-title"><?php echo _( 'Grados Académicos' ); ?></div>
			<div class="db-card-value"><?php echo $grades_count; ?></div>
		</div>
		<div class="db-card purple">
			<div class="db-card-title"><?php echo _( 'Casos de Disciplina' ); ?></div>
			<div class="db-card-value"><?php echo $referrals_count; ?></div>
		</div>
	</div>

	<!-- Bar Chart Full Width for Grade Levels -->
	<div class="db-chart-row">
		<div class="db-chart-container full-width">
			<div class="db-chart-title"><?php echo _( 'Estudiantes por Grado Académico' ); ?></div>
			<?php
			$grade_data_RET = DBGet( "SELECT sg.title AS grade_title, COUNT(se.student_id) AS cnt 
				FROM student_enrollment se 
				JOIN school_gradelevels sg ON (se.grade_id = sg.id) 
				WHERE se.syear = '" . UserSyear() . "' AND se.school_id = '" . UserSchool() . "' 
				GROUP BY sg.title, sg.sort_order 
				ORDER BY sg.sort_order" );

			$grade_chart = [ 0 => [], 1 => [] ];
			foreach ( (array) $grade_data_RET as $row )
			{
				$grade_chart[0][] = $row['GRADE_TITLE'];
				$grade_chart[1][] = (int) $row['CNT'];
			}

			if ( ! empty( $grade_chart[0] ) )
			{
				echo CustomChart( 'bar', $grade_chart, _( 'Estudiantes' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>

	<!-- Centered Doughnut Chart for Gender -->
	<div class="db-chart-row">
		<div class="db-chart-container circular-chart">
			<div class="db-chart-title" style="text-align: center;"><?php echo _( 'Distribución por Género' ); ?></div>
			<?php
			$gender_data_RET = DBGet( "SELECT s.custom_200000000 AS gender, COUNT(s.student_id) AS cnt 
				FROM students s 
				JOIN student_enrollment se ON (s.student_id = se.student_id) 
				WHERE se.syear = '" . UserSyear() . "' AND se.school_id = '" . UserSchool() . "' 
				GROUP BY s.custom_200000000" );

			$gender_chart = [ 0 => [], 1 => [] ];
			foreach ( (array) $gender_data_RET as $row )
			{
				$gender_label = $row['GENDER'] === 'Male' ? _( 'Masculino' ) : ($row['GENDER'] === 'Female' ? _( 'Femenino' ) : _( 'Otro / No especificado' ));
				$gender_chart[0][] = $gender_label;
				$gender_chart[1][] = (int) $row['CNT'];
			}

			if ( ! empty( $gender_chart[0] ) )
			{
				echo CustomChart( 'doughnut', $gender_chart, _( 'Género' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>
	<?php
}
elseif ( $tab === 'grades' )
{
	// Academic tab
	// KPIs: Average grade percentage
	$avg_grade = DBGetOne( "SELECT ROUND(AVG(grade_percent), 1) FROM student_report_card_grades WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$avg_grade = $avg_grade !== null ? $avg_grade . '%' : 'N/A';

	$passing_count = (int) DBGetOne( "SELECT COUNT(*) FROM student_report_card_grades WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' AND grade_percent >= 55.0" );
	$failing_count = (int) DBGetOne( "SELECT COUNT(*) FROM student_report_card_grades WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' AND grade_percent < 55.0" );
	$total_grades = $passing_count + $failing_count;
	$pass_rate = $total_grades > 0 ? ROUND( ($passing_count / $total_grades) * 100, 1 ) . '%' : 'N/A';

	?>
	<div class="db-grid">
		<div class="db-card blue">
			<div class="db-card-title"><?php echo _( 'Promedio General' ); ?></div>
			<div class="db-card-value"><?php echo $avg_grade; ?></div>
		</div>
		<div class="db-card green">
			<div class="db-card-title"><?php echo _( 'Tasa de Aprobación' ); ?></div>
			<div class="db-card-value"><?php echo $pass_rate; ?></div>
		</div>
		<div class="db-card orange">
			<div class="db-card-title"><?php echo _( 'Evaluaciones Registradas' ); ?></div>
			<div class="db-card-value"><?php echo $total_grades; ?></div>
		</div>
	</div>

	<!-- Course averages full width -->
	<div class="db-chart-row">
		<div class="db-chart-container full-width">
			<div class="db-chart-title"><?php echo _( 'Promedio de Calificaciones por Curso (Top 10)' ); ?></div>
			<?php
			$course_data_RET = DBGet( "SELECT course_title, ROUND(AVG(grade_percent) / 5.0, 1) AS avg_g 
				FROM student_report_card_grades 
				WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' 
				GROUP BY course_title 
				ORDER BY avg_g DESC 
				LIMIT 10" );

			$course_chart = [ 0 => [], 1 => [] ];
			foreach ( (array) $course_data_RET as $row )
			{
				// Truncate course name for layout
				$c_name = strlen($row['COURSE_TITLE']) > 25 ? substr($row['COURSE_TITLE'], 0, 22) . '...' : $row['COURSE_TITLE'];
				$course_chart[0][] = $c_name;
				$course_chart[1][] = (float) $row['AVG_G'];
			}

			if ( ! empty( $course_chart[0] ) )
			{
				echo CustomChart( 'bar', $course_chart, _( 'Promedio (Escala 0-20)' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>

	<!-- Centered Passing vs Failing Pie Chart -->
	<div class="db-chart-row">
		<div class="db-chart-container circular-chart">
			<div class="db-chart-title" style="text-align: center;"><?php echo _( 'Alumnos Aprobados vs Desaprobados' ); ?></div>
			<?php
			$status_chart = [ 0 => [ _( 'Aprobados (>=11)' ), _( 'Desaprobados (<11)' ) ], 1 => [ $passing_count, $failing_count ] ];

			if ( $total_grades > 0 )
			{
				echo CustomChart( 'pie', $status_chart, _( 'Rendimiento' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>

	<div class="db-chart-row">
		<!-- Top 5 Students -->
		<div class="db-chart-container">
			<div class="db-chart-title"><?php echo _( 'Top 5 Estudiantes Sobresalientes' ); ?></div>
			<table class="db-table">
				<thead>
					<tr>
						<th><?php echo _( 'Estudiante' ); ?></th>
						<th><?php echo _( 'Promedio (Escala 0-20)' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$top_students = DBGet( "SELECT CONCAT(s.first_name, ' ', s.last_name) AS student_name, ROUND(AVG(g.grade_percent) / 5.0, 2) AS avg_g 
						FROM student_report_card_grades g 
						JOIN students s ON (g.student_id = s.student_id) 
						WHERE g.syear = '" . UserSyear() . "' AND g.school_id = '" . UserSchool() . "' 
						GROUP BY s.first_name, s.last_name, s.student_id 
						ORDER BY avg_g DESC 
						LIMIT 5" );

					if ( $top_students )
					{
						foreach ( $top_students as $st )
						{
							echo '<tr>
								<td>' . $st['STUDENT_NAME'] . '</td>
								<td><strong>' . $st['AVG_G'] . '</strong></td>
							</tr>';
						}
					}
					else
					{
						echo '<tr><td colspan="2">' . _( 'No hay registros' ) . '</td></tr>';
					}
					?>
				</tbody>
			</table>
		</div>

		<!-- Bottom 5 Students -->
		<div class="db-chart-container">
			<div class="db-chart-title"><?php echo _( 'Estudiantes con Bajo Rendimiento (Requieren Apoyo)' ); ?></div>
			<table class="db-table">
				<thead>
					<tr>
						<th><?php echo _( 'Estudiante' ); ?></th>
						<th><?php echo _( 'Promedio (Escala 0-20)' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$bottom_students = DBGet( "SELECT CONCAT(s.first_name, ' ', s.last_name) AS student_name, ROUND(AVG(g.grade_percent) / 5.0, 2) AS avg_g 
						FROM student_report_card_grades g 
						JOIN students s ON (g.student_id = s.student_id) 
						WHERE g.syear = '" . UserSyear() . "' AND g.school_id = '" . UserSchool() . "' 
						GROUP BY s.first_name, s.last_name, s.student_id 
						ORDER BY avg_g ASC 
						LIMIT 5" );

					if ( $bottom_students )
					{
						foreach ( $bottom_students as $st )
						{
							echo '<tr>
								<td>' . $st['STUDENT_NAME'] . '</td>
								<td style="color: #FF4136;"><strong>' . $st['AVG_G'] . '</strong></td>
							</tr>';
						}
					}
					else
					{
						echo '<tr><td colspan="2">' . _( 'No hay registros' ) . '</td></tr>';
					}
					?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}
elseif ( $tab === 'discipline' )
{
	// Discipline tab
	$referrals_count = (int) DBGetOne( "SELECT COUNT(id) FROM discipline_referrals WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$contacted_parents_count = (int) DBGetOne( "SELECT COUNT(id) FROM discipline_referrals WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' AND category_3 = 'Y'" );

	?>
	<div class="db-grid">
		<div class="db-card orange">
			<div class="db-card-title"><?php echo _( 'Total Casos Reportados' ); ?></div>
			<div class="db-card-value"><?php echo $referrals_count; ?></div>
		</div>
		<div class="db-card green">
			<div class="db-card-title"><?php echo _( 'Padres Contactados' ); ?></div>
			<div class="db-card-value"><?php echo $contacted_parents_count; ?></div>
		</div>
	</div>

	<!-- Most common infractions full width -->
	<div class="db-chart-row">
		<div class="db-chart-container full-width">
			<div class="db-chart-title"><?php echo _( 'Tipos de Faltas de Conducta más Frecuentes' ); ?></div>
			<?php
			$infractions_RET = DBGet( "SELECT category_1 AS label, COUNT(id) AS cnt 
				FROM discipline_referrals 
				WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' 
				GROUP BY category_1 
				ORDER BY cnt DESC 
				LIMIT 7" );

			$inf_chart = [ 0 => [], 1 => [] ];
			foreach ( (array) $infractions_RET as $row )
			{
				$label = !empty($row['LABEL']) ? $row['LABEL'] : _( 'Desconocida / Sin categorizar' );
				$inf_chart[0][] = strlen($label) > 25 ? substr($label, 0, 22) . '...' : $label;
				$inf_chart[1][] = (int) $row['CNT'];
			}

			if ( ! empty( $inf_chart[0] ) )
			{
				echo CustomChart( 'bar', $inf_chart, _( 'Cantidad' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>

	<!-- Referrals evolution by month full width -->
	<div class="db-chart-row">
		<div class="db-chart-container full-width">
			<div class="db-chart-title"><?php echo _( 'Evolución Mensual de Casos' ); ?></div>
			<?php
			$date_col = ($DatabaseType === 'mysql') ? "SUBSTRING(entry_date, 1, 7)" : "SUBSTRING(entry_date::text, 1, 7)";
			$monthly_ref_RET = DBGet( "SELECT $date_col AS label, COUNT(id) AS cnt 
				FROM discipline_referrals 
				WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' 
				GROUP BY label 
				ORDER BY label" );

			$monthly_chart = [ 0 => [], 1 => [] ];
			foreach ( (array) $monthly_ref_RET as $row )
			{
				$monthly_chart[0][] = $row['LABEL'];
				$monthly_chart[1][] = (int) $row['CNT'];
			}

			if ( ! empty( $monthly_chart[0] ) )
			{
				echo CustomChart( 'line', $monthly_chart, _( 'Casos por Mes' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>
	<?php
}
elseif ( $tab === 'finance' && User( 'PROFILE' ) === 'admin' )
{
	// Finance tab (Admin only)
	$total_fees = (float) DBGetOne( "SELECT COALESCE(SUM(amount), 0) FROM billing_fees WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$total_payments = (float) DBGetOne( "SELECT COALESCE(SUM(amount), 0) FROM billing_payments WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "'" );
	$balance = $total_fees - $total_payments;

	$collected_rate = $total_fees > 0 ? ROUND( ($total_payments / $total_fees) * 100, 1 ) . '%' : 'N/A';

	?>
	<div class="db-grid">
		<div class="db-card blue">
			<div class="db-card-title"><?php echo _( 'Total Facturado' ); ?></div>
			<div class="db-card-value"><?php echo 'S/ ' . number_format( $total_fees, 2 ); ?></div>
		</div>
		<div class="db-card green">
			<div class="db-card-title"><?php echo _( 'Total Recaudado (Cobros)' ); ?></div>
			<div class="db-card-value"><?php echo 'S/ ' . number_format( $total_payments, 2 ); ?></div>
		</div>
		<div class="db-card orange">
			<div class="db-card-title"><?php echo _( 'Saldo Pendiente' ); ?></div>
			<div class="db-card-value"><?php echo 'S/ ' . number_format( $balance, 2 ); ?></div>
		</div>
		<div class="db-card purple">
			<div class="db-card-title"><?php echo _( 'Porcentaje Recaudado' ); ?></div>
			<div class="db-card-value"><?php echo $collected_rate; ?></div>
		</div>
	</div>

	<!-- Billing vs Collection full width -->
	<div class="db-chart-row">
		<div class="db-chart-container full-width">
			<div class="db-chart-title"><?php echo _( 'Facturación vs Recaudación Mensual' ); ?></div>
			<?php
			$date_col_fees = ($DatabaseType === 'mysql') ? "SUBSTRING(assigned_date, 1, 7)" : "SUBSTRING(assigned_date::text, 1, 7)";
			$fees_by_month_RET = DBGet( "SELECT $date_col_fees AS label, SUM(amount) AS cnt 
				FROM billing_fees 
				WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' 
				GROUP BY label 
				ORDER BY label", [], [ 'label' ] );

			$date_col_pays = ($DatabaseType === 'mysql') ? "SUBSTRING(payment_date, 1, 7)" : "SUBSTRING(payment_date::text, 1, 7)";
			$pays_by_month_RET = DBGet( "SELECT $date_col_pays AS label, SUM(amount) AS cnt 
				FROM billing_payments 
				WHERE syear = '" . UserSyear() . "' AND school_id = '" . UserSchool() . "' 
				GROUP BY label 
				ORDER BY label", [], [ 'label' ] );

			$months = array_unique( array_merge( array_keys( (array) $fees_by_month_RET ), array_keys( (array) $pays_by_month_RET ) ) );
			sort( $months );

			$chart_data = [];
			$chart_data['Facturado'] = [ 0 => [], 1 => [] ];
			$chart_data['Cobrado'] = [ 0 => [], 1 => [] ];

			foreach ( $months as $m )
			{
				$chart_data['Facturado'][0][] = $m;
				$chart_data['Facturado'][1][] = isset( $fees_by_month_RET[$m] ) ? (float) $fees_by_month_RET[$m][0]['CNT'] : 0.0;

				$chart_data['Cobrado'][0][] = $m;
				$chart_data['Cobrado'][1][] = isset( $pays_by_month_RET[$m] ) ? (float) $pays_by_month_RET[$m][0]['CNT'] : 0.0;
			}

			if ( ! empty( $months ) )
			{
				echo CustomChart( 'bar', $chart_data, _( 'Comparación Mensual' ) );
			}
			else
			{
				echo '<p>' . _( 'No hay datos disponibles' ) . '</p>';
			}
			?>
		</div>
	</div>
	<?php
}

// Render tab footer
PopTable( 'footer' );
