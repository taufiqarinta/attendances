USE [dbHRDprd]
GO
/****** Object:  StoredProcedure [dbo].[spTMCreatePersonnelv2]    Script Date: 16/12/2026 13.27.11 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO


/* PROSES TM
adit(20150513) : proses tm berdasar cutoff pake closing
cek lagi ada kolom yg masi nda sama
StandardLate	AbsReport	AbsDT	AtnReport	AtnDT	TipeOvertime	StatusOvertime
set dateformat dmy
Exec spTMCreatePersonnelv2 '61097','201505de','VEL','step5'
select * from tmpersonnel where
personnelno='61097' and validfrom between  '23/4/2015' and '22/5/2015'
160927	optimize hxxp://fekys.blogspot.co.id/2013/10/cara-mempercepat-proses-query-di-ms-sql.html
170824	optimize print nocount
180324	khusus '13035','13036','13037','13038','11273','11274','11659','34634' DIR
180915	tmcutoffmst dan dtl (koperasi)
181001	tambah DWS 5DAYJ jumat plg jam 16.30
190709	RFC Rubah Rumus Payroll, <TglMasuk dan >=TglResign selain Minggu(MI) dibuat X
190731	ada temuan dr pak paulus kl bu jujuk / hrd cabang bs pakai jadwal ini sehingga sharusnya ada pot.telat jd tdk telat
		jd ak proteksi hanya Driver dan Kernet saja yg bisa pakai jadwal ini
190814	paulus, disable rumus paksa jika @jmlovertime > 0 maka @intrpt10=5
190820	paulus, 13184 tg 20190816 5DAYJ plg e 16:03 kok dianggap . ?
190912	Mdn_rifa : kok 721x72 tgl 11.09.2019 finger jam  07:17 tp nda finger pulang = L2 seharusnya kan X
190914	Anna u kasus 190912  721x72 tgl 11 kl dikasi lupa absen nda bisa krn ybs L2 (kondisi @LevelLate='LLLLL' ditolak) , jd kondisi tsb aku hapus biar bs lupa absen
190917	Anna penyecualian khusus divisi sales dan marketing pake rumus lama
190918	Anna 11025 tgl 14 telat >20mnt tp nda finger out, pingin L3 jangan .. , akhirnya di attendance ditambahin L1,L2,L3
		Anna 13660 tgl 14 In = 08:08 Out = 11:46 Ini tdk bisa diattandances pulang awal , apakah sdh ada proteksi perihal 4jam kerja ya ? tetep pake rumus lama
200902	yosephin tm50 citeureup knp ada yg resign pdhl sdh beda bulan		
201109	tambah niknum (tp blm diapa2in)
220202	tambah PADeduction10 kolom Comp
260313	fix error arithmetchi overflow 
*/
/* JADWAL KHUSUS EXPEDISI
7DAY1E slama 1 hari kl sdh finger IN maka dianggap masuk walau pun tdk OUT [
*/


ALTER PROCEDURE [dbo].[spTMCreatePersonnelv2](
	@PersonnelNo As Varchar(20),
	@Periode As Varchar(6),
	@UserHR As Varchar(50),
	@Mode as varchar(50),
	@Print as char(1)=null,
	@BypassClosing as char(1) = null
)
AS
BEGIN
	
	set dateformat dmy
	set nocount on
	--create table #dws ( NIK varchar(10),PA char(4),EEG char(4),EESG char(4),EG varchar(50),Region varchar(50),DW1 varchar(50),DW2 varchar(50),DW3 varchar(50),DW4 varchar(50),DW5 varchar(50),DW6 varchar(50),DWS varchar(50),DW1dt datetime,DW2dt datetime,DW3dt datetime,DW4dt datetime,DW5dt datetime,DW6dt datetime,DWSdt datetime,DW1by varchar(50),DW2by varchar(50),DW3by varchar(50),DW4by varchar(50),DW5by varchar(50),DW6by varchar(50),DWSby varchar(50),Keterangan varchar(200) )		
	create table #dws ( NIK varchar(20),DWS varchar(50) )		

	declare @msg varchar(100),@c int,
		@FirstName varchar(100),@Comp char(4),@Plant char(4),@EEG char(4),@EESG char(4),@CompDesc varchar(100),@PlantDesc varchar(100),
		@Divisi varchar(100),@Dept varchar(100),@Section varchar(100),@Title varchar(100),@GroupKerja varchar(100),@cLevel varchar(2),
		@TglMasuk datetime, @TglKeluar datetime,@TglKeluarPy datetime,
		@EEGrouping varchar(50),@Region varchar(50),
		@cekstart datetime, @cekfinish datetime,
		@NikNum varchar(20)

	select @msg = 'TM Closed',@c =0,@cekstart=getdate(),@Print=isnull(@Print,'0')
	
	/*
	Step1		: validasi closing
	Step2		: set cutoff start & finish
	Step3		: init tm & #tr
	Step4		: loop tm & #tr @VF and @ED -> #tr1
		Step4a	: Workschedule
		Step4b	: Finger
		Step4c	: Deduction
		Step4d	: Absences
		Step4e	: Attendances
		Step4f	: Overtime
		Step4g	: Report Mapping
	Step5		: update all row  
	Step6		: update #tr1 -> TMPersonnel
	*/

	select @NikNum=NikNum,@FirstName=FirstName,@Comp=Comp,@Plant=PA,@EEG=EEGroup,@EESG=EESubgroup,@TglMasuk=MarFrom,@TglKeluar=TglResignEf,@TglKeluarPy=TglResignPy 
	from PAPersonalData with(nolock) where PersonnelNo=@PersonnelNo and Status=1
	
	select @Divisi=isnull(DivDesc,''),@Dept=isnull(DeptDesc,''),@Section=isnull(JobDesc,''),@Title=isnull(Posisi,''),@GroupKerja=isnull(GroupKerja,'') ,@cLevel=isnull(cLevel,'')
	from fcGetTableOrgAssign10(@PersonnelNo)
		
	set @CompDesc = isnull((select top 1 Nama from Comp with(nolock) where Code = @Comp),'')
	set @PlantDesc = isnull((select top 1 Nama from Plant with(nolock)  where Code = @Plant),'')
	
	set @EEGrouping = isnull((select GroupingName from EmployeeSubgroupGrouping with(nolock) where [Status]=1 and GroupingType='WorkSche' and Eegroup=@EEG and EESubgroup=@EESG ), '')
	set @Region = isnull((select GroupingName from PersonnelSubareaGrouping with(nolock) where [Status]=1 and GroupingType='WorkSche' and PersonnelArea=@Plant ), '')
	
	if @Print='1' 
	begin
	print '#####################################'
	print '@PersonnelNo	'+char(9)+'= '+cast(@PersonnelNo as varchar(max))
	print '@TglMasuk		'+char(9)+'= '+convert(char(8),@TglMasuk,112)
	print '@TglKeluar		'+char(9)+'= '+convert(char(8),@TglKeluar,112)
	print '@TglKeluarPy	'+char(9)+'= '+convert(char(8),@TglKeluarPy,112)
	
	print '#####################################'
	print ''
	print '#####################################'
	print '>Step1 :  validasi closing           '
	print '#####################################'	
	print '@Comp = ' + cast(@Comp as varchar(max))
	print '@Plant = ' + cast(@Plant as varchar(max))
	print '@EEG = ' + cast(@EEG as varchar(max))
	print '@EESG = ' + cast(@EESG as varchar(max))
	print '@EEGrouping = ' + cast(@EEGrouping as varchar(max))
	print '@Region = ' + cast(@Region as varchar(max))
	print '@Section = ' + cast(@Section as varchar(max))
	end
--	/* cek sudah closing belum */

	declare @StatusClosing varchar(1)
	select @StatusClosing='0'
	select @StatusClosing=dbo.fcGetValidasiClosing (@PersonnelNo,'',@Periode,'TM') 
	select @StatusClosing=isnull(@StatusClosing,'0')
	
	if @Print='1' 
	begin
	print '@Periode = ' + cast(@Periode as varchar(max))
	print '@StatusClosing = ' + cast(@StatusClosing as varchar(max))
	end
	
	/* paksa close kl mo proses nik yg sdh 3 bln resign */
	if datediff(month,getdate(),@TglKeluar) <= -3 set @StatusClosing='0'
	
	/* bypass closing */
	if isnull(@BypassClosing,'0') = '1' set @StatusClosing = '1'
	


	if @Print='1' 
	begin
	print ''
	print '#####################################'		
	print '>Step2 :  set cutoff TM              '
	print '#####################################'
	end
	declare	@PeriodeLalu  varchar(6),				--201504	
			@ValidFrom  datetime,					--01/05/2015
			@VF  datetime,@ED  datetime,			--23/04/2015 - 22/05/2015
			@VF01  datetime,@ED31  datetime,		--01/04/2015 - 31/05/2015
			@VFTgl  int  ,@EDTgl  int				--23 22
	set @ValidFrom = '01/' + substring(@Periode,5,2) + '/' + substring(@Periode,0,5)
	set @PeriodeLalu = convert(char(6),dateadd(month,-1,@Validfrom),112)
	
	select @VF=VF,@ED=ED from fcGetCutoff(@Periode,@Comp)
	select @VF=isnull(@VF,'1/1/1900'),@ED=isnull(@ED,'1/1/1900')		
	set @VF01 = cast(cast('01' as char(2)) + '/' + cast(month(@VF) as char(2)) + '/' + cast(year(@VF) as char(4)) as datetime)
	--150610 harus e diproses 23-31 krn cutoff e krywn resign sampe 31
	declare @UmurBln int
	set @UmurBln = (SELECT DAY(DATEADD(DD,-1,DATEADD(MM,DATEDIFF(MM,-1,@ED ),0))) )
	set @ED31 = cast(cast(@UmurBln as char(2)) + '/' + cast(month(@ED) as char(2)) + '/' + cast(year(@ED) as char(4)) as datetime)
	set @ED = @ED31	
	select @VFTgl=substring( convert(varchar(10),@VF,103) ,1,2),@EDTgl=substring( convert(varchar(10),@ED,103) ,1,2)
	
	/* paksa close kl tmcutoff blm disetting */
	If @VF ='1/1/1900' set @StatusClosing='0'
	If @ED ='1/1/1900' set @StatusClosing='0'

	if @Print='1' 
	begin
	print '@Periode = ' + cast(@Periode as varchar(max))
	print '@PeriodeLalu = ' + cast(@PeriodeLalu as varchar(max))
	print '@ValidFrom = ' + cast(@ValidFrom as varchar(max))
	print '@VF = ' + cast(@VF as varchar(max))
	print '@ED = ' + cast(@ED as varchar(max))
	print '@VF01 = ' + cast(@VF01 as varchar(max))
	print '@ED31 = ' + cast(@ED31 as varchar(max))
	print '@VFTgl = ' + cast(@VFTgl as varchar(max))
	print '@EDTgl = ' + cast(@EDTgl as varchar(max))
	
	print 'validasi if orang baru yg masuk diatas tgl cutoff'
	print 'di proses mulai tgl 1 blnlalu-31 blnini biar gantungan gajinya tdk 1x gaji'
	end
	if convert(char(8),@TglMasuk,112) >= convert(char(8),@VF,112) and
		convert(char(8),@TglMasuk,112) < convert(char(8),@ValidFrom,112) 
	begin
		set @VF = @VF01
	end

	if @Print='1' 	print '@StatusClosing = ' + cast(@StatusClosing as varchar(max))
	
		
	if @StatusClosing = '1'
	begin
		set @msg = ''

		if @Print='1' 
		begin
		print ''
		print '#####################################'
		print '>Step3 : init n create table #tr     '
		print '#####################################'
		end
		
		if @Print='1' print 'init for fix IN OUT finger'
		--adit(13.02.2014) : betulin IN OUT SPS yg pake enterprise 2000c
		Exec spFixINOUTPersonnel @PersonnelNo
		if @Print='1' print 'init for validasi OT'
		--adit(13.05.2015) : validasi OT brdasarkan cutoff 23-22
		exec spPAValidasiOT10v2 @PersonnelNo,@Periode
		
		if @Print='1' print '#tr_WS'
		select PA.PersonnelNo, CF.ValidFrom, CF.EndDate,
				WorkSchedule=cast('00000' as varchar(10)), EE.GroupingName As EEGrouping, SA.GroupingName As PSAGrouping,
				PA.Comp, PA.PA As Plant, PA.PA As PersonnelArea, EEGroup=cast(PA.EEGroup as varchar(4)), EESubgroup=cast(PA.EESubgroup as varchar(4)),
				getdate() As Crtd, @UserHR As Crby, getdate() As Chgd, @UserHR As Chby, Status=cast(1 as bit),
				cast('DWSDWSDWSDWSDWS' as varchar(25)) As DailyWS, 
				getdate() As PlannedStart, getdate() As PlannedFinish,
				getdate() As BeginTolStart, getdate() As EndTolStart, 
				getdate() As BeginTolFinish, getdate() As EndTolFinish, 
				getdate() As ActualStart, getdate() As ActualFinish,
				getdate() As StandardLate, 
				-1 As MinuteLate, -1 As MinuteWork, -1 As PlannedWork,
				'DWSDWSDWSD' As PlannedDayType, 'LLLLL' As LevelLate,
				'1234567890' As AbsReport, '1234567890' As AbsDT,
				'1234567890' As AtnReport, '1234567890' As AtnDT,
				FirstName=cast(dbo.fcGetMixedSentences(PA.FirstName) As varchar(200)), -10 As IntRpt10,
				PA.JobKey As JobKey, PA.OrgKey As OrgKey,
				-10 As JmlL1, -10 As JmlL2, -10 As JmlL3, -10 As JmlL4,
				-10 As JmlCuti, -10 As JmlMangkir, -10 As JmlDinas, -10 As JmlIjin, -10 As JmlSakit, - 10 As JmlMasuk,
				TipeOvertime=cast('INTERNAL' As varchar(50)) , -10 As JmlOvertime, RasioOvertime=cast(0 As decimal(18,2)) ,
				FeeLate=cast(0 As money), -10 As JmlDispensasi, JmlRasioOT=cast(0 As decimal(18,2)) ,
				'INTERNAL' as StatusOvertime, getdate() as StartOT, getdate() as FinishOT,
				getdate() as ASO, getdate() as AFO,FinalActionOT=cast( 'INTERNAL' as varchar(200)),
				cast('INTERNAL' as varchar(200)) as Divisi , cast('INTERNAL' as varchar(200)) as Dept, cast('INTERNAL' as varchar(200)) as Section, cast('INTERNAL' as varchar(200)) as Title,
				cast('INTERNAL' as varchar(200)) as GroupKerja
		into #tr_WS		
		from PAPersonalData PA inner join 
			EmployeeSubgroupGrouping EE on  PA.EEGroup = EE.EEGroup and PA.EESubgroup = EE.EESubgroup inner join 
			PersonnelSubareaGrouping SA on PA.PA = SA.PersonnelArea inner join
			PAWorkSchedulegroup CF on EE.Groupingname=CF.EEGrouping and SA.Groupingname=CF.Region
		where 	EE.GroupingType = 'WorkSche'
			and SA.GroupingType = 'WorkSche' and SA.Status=1
			and PA.PersonnelNo = @PersonnelNo
			and PA.Status = 1
			and convert(char(6),CF.ValidFrom,112) >= @PeriodeLalu
			and convert(char(6),CF.EndDate,112) <= @Periode
		
		if @Print='1' print '#tr1 kosongan'
		select top 1 * into #tr1 from #tr_WS with(nolock) where convert(varchar(6),ValidFrom,112) = @PeriodeLalu
		delete from #tr1

		if @UserHR='ADITX' 
			begin
				select * from #tr1
			end
			
		if @Print='1' print '#tr_finger kosongan'
		select top 1 PersonnelNo,CurrentDateTime,CheckType into #tr_finger from TRTerimaData with(nolock) where 
			PersonnelNo = @PersonnelNo and CurrentDateTime = @VF 
		delete from #tr_finger

		if @Print='1' print '#tr_deduction'
		--select Code, Nama, Nilai1, Nilai2 into #tr_deduction from PADeduction with(nolock) where 
		--	substring(Nama,1,1)='L' and PersonnelArea = @Plant and Status = 1

		--220202	tambah PADeduction10 kolom Comp
		select Comp, Nama, Nilai1, Nilai2 into #tr_deduction from PADeduction10 with(nolock) where 
			substring(Nama,1,1)='L' and Comp=@Comp and PersonnelArea = @Plant and Status = 1

		if @Print='1' print '#tr_abs'
		select distinct ValidFrom,EndDate,AbsenceType,AbsRpt,AbsDT,Nama into #tr_abs from (
		select ValidFrom,EndDate,AbsenceType,AbsRpt=t2.ToReport,AbsDT=t2.DayType,Nama from PAAbsences t1 with(nolock) inner join PAAbsencesType t2 on t1.AbsenceType=t2.Code where
					PersonnelNo=@PersonnelNo and ValidFrom between @VF01 and @ED and t1.Status=1 and t2.Status=1 and t1.Approval2=1
		union all
		select ValidFrom,EndDate,AbsenceType,AbsRpt=t2.ToReport,AbsDT=t2.DayType,Nama from PAAbsences t1 with(nolock) inner join PAAbsencesType t2 on t1.AbsenceType=t2.Code where
					PersonnelNo=@PersonnelNo and enddate between @VF01 and @ED and t1.Status=1 and t2.Status=1 and t1.Approval2=1
		 ) x
		
		if @Print='1' print '#tr_atn'

		select distinct ValidFrom,EndDate,AbsenceType,AtnRpt,AtnDT,Nama into #tr_atn from (
		select ValidFrom,EndDate,AbsenceType,AtnRpt=t2.ToReport,AtnDT=t2.DayType,Nama from PAAttendances t1 with(nolock) inner join PAAttendancesType t2 on t1.AbsenceType=t2.Code where
					PersonnelNo=@PersonnelNo and ValidFrom between @VF01 and @ED and t1.Status=1 and t2.Status=1 and t1.Approval=1
		union all
		select ValidFrom,EndDate,AbsenceType,AtnRpt=t2.ToReport,AtnDT=t2.DayType,Nama  from PAAttendances t1 with(nolock) inner join PAAttendancesType t2 on t1.AbsenceType=t2.Code where
					PersonnelNo=@PersonnelNo and EndDate between @VF01 and @ED and t1.Status=1 and t2.Status=1 and t1.Approval=1
		 ) x	

		 
		if @Print='1' print '#tr_ot'
		select distinct ValidFrom,EndDate,HoursOT,StartOT,FinishOT,ActualStart,ActualFinish,OvertimeType,OvertimeStatus,FinalAction into #tr_ot from (
		select ValidFrom,EndDate,HoursOT,StartOT,FinishOT,ActualStart,ActualFinish,OvertimeType,OvertimeStatus,FinalAction from PAOvertime with(nolock) where 
					PersonnelNo=@PersonnelNo and ValidFrom between @VF01 and @ED and [Status] = 1	and FinalAction = 'VALID'
		union all
		select ValidFrom,EndDate,HoursOT,StartOT,FinishOT,ActualStart,ActualFinish,OvertimeType,OvertimeStatus,FinalAction from PAOvertime with(nolock) where 
					PersonnelNo=@PersonnelNo and EndDate between @VF01 and @ED and [Status] = 1	and FinalAction = 'VALID'
		 ) x

		 
		if @Print='1' 
		begin
		print ''
		print '#####################################'
		print '>Step4 : loop VF ED -> #tr1          '
		print '#####################################'
		end
		declare @i int,@iMax int,@iDate datetime,@iDateBesok datetime,@iPeriode varchar(6),@iTgl int,@DayofWeek int
		set @i = 0			;set @iMax = datediff(day,@VF,@ED)			--select datediff(day,'23/4/2015','22/5/2015')
		set @iDate = @VF												--@idate		=23/4/2015 00:00
		while (@i <= @iMax)
		begin
			set @iPeriode = convert(varchar(6),@iDate,112)		
			set @iTgl=substring(Convert(varchar(10),@iDate,103),1,2)
			set @iDateBesok = dateadd(day,1,@iDate)						--@iDateBesok	=24/4/2015 00:00

			select @DayofWeek=DATEPART(dw, @iDate)						--@DayofWeek	=5 / kamis 
			if @Print='1' 
			begin
			print '@i = ' + cast(@i as varchar(max))
			print '@iDate = ' + convert(varchar(8),@iDate,112)
			print '@iPeriode = ' + cast(@iPeriode as varchar(max))
			print '@iTgl = ' + cast(@iTgl as varchar(max)) 
			print '@DayofWeek = ' + cast(@DayofWeek as varchar(max))
			end
			

			if @Print='1' print 'insert #tr1'
			insert into #tr1
			select PersonnelNo, ValidFrom=@iDate, EndDate,
				WorkSchedule, EEGrouping, PSAGrouping,
				Comp, Plant, PersonnelArea, EEGroup, EESubgroup,
				Crtd, Crby,Chgd, Chby, Status,
				DailyWS, 
				PlannedStart,PlannedFinish,
				BeginTolStart,EndTolStart, 
				BeginTolFinish,EndTolFinish, 
				ActualStart,ActualFinish,
				StandardLate, 
				MinuteLate, MinuteWork, PlannedWork,
				PlannedDayType, LevelLate,
				AbsReport, AbsDT,
				AtnReport, AtnDT,
				FirstName, IntRpt10,
				JobKey, OrgKey,
				JmlL1, JmlL2, JmlL3, JmlL4,
				JmlCuti, JmlMangkir, JmlDinas, JmlIjin, JmlSakit, JmlMasuk,
				TipeOvertime, JmlOvertime, RasioOvertime,
				FeeLate, JmlDispensasi, JmlRasioOT,
				StatusOvertime,StartOT,FinishOT,
				ASO,AFO, FinalActionOT,
				Divisi , Dept, Section, Title,
				GroupKerja
			from #tr_WS with(nolock) where convert(char(6),ValidFrom,112) = @iPeriode

			if @UserHR='ADITEST' 
			begin
				select * from #tr1
			end

			if @Print='1' print '### WorkSchedule Step4a ###'
			declare	@WorkSchedule varchar(10), @DWS varchar(25),
					@JobDesc varchar(200),
					@DayType varchar(10),
					@Hours1 int,				--decimal(8,2),	--
					@Hours2 int,				--decimal(8,2),	--
					@PlannedStart datetime,
					@PlannedFinish datetime,
					@BeginTolStart datetime,
					@EndTolStart datetime,
					@BeginTolFinish datetime,
					@EndTolFinish datetime,
					@ActualStart datetime,
					@ActualFinish datetime,
					@StandardLate datetime, 
					@PlannedWork int,
					@PlannedDayType varchar(25),
					@TipeOT varchar(10),
					@StartOT datetime,
					@FinishOT datetime,
					@ASO datetime,
					@AFO datetime,
					@MinuteLate int,
					@MinuteWork int,
					@LevelLate varchar(10)

			
-------------------------------------------- DWS ----------------------------------------------			
			/*	180428 haruse sdh bs pake ini cm tinggal tunggu momen aja
				181001 momen e pas tambah jadwal jumat plg jam 16.30 krn IM skalian aktifin ini ,tp masi blm brani tak aktifin
				190422 coba diaktifkan lagi
			*/				
			delete from #dws
			insert into #dws exec spGetDWS @PersonnelNo,@iDate,'master'
			select @DWS=DWS from #dws with(nolock)
			if @Print='1' print '@DWS'+char(9)+' : '+@DWS

-------------------------------------------- DWS ----------------------------------------------		

			if @Print='1' print 'insert into #tr_finger'
			delete from #tr_finger
			
			if left(@DWS,5)<>'M0000'
			begin
				insert into #tr_finger
				select PersonnelNo,CurrentDateTime,CheckType from TRTerimaData with(nolock) where 
					PersonnelNo = @PersonnelNo and CurrentDateTime between @iDate and dateadd(hour,12,dateadd(day,2,@iDate))	--23/5/2015 00:00 - 24/5/2015 12:00
				order by CurrentDateTime asc	
			end
			if left(@DWS,5)='M0000'	--200430 Bu Jujuk nik 11108 tgl 26.04.2020 M0000-0500 kok nda bs baca finger tgl25 jam 23 
			begin
				insert into #tr_finger
				select PersonnelNo,CurrentDateTime,CheckType from TRTerimaData with(nolock) where 
				PersonnelNo= @PersonnelNo and CurrentDateTime between dateadd(hour,-2,@iDate) and dateadd(hour,12,dateadd(day,2,@iDate))	--23/5/2015 00:00 - 24/5/2015 12:00
				order by CurrentDateTime asc
			end

			

			set @DayType = (select DayType from TMDailyWorkSchedule with(nolock) where Code = @DWS and status = 1)
			if @Print='1' print ''
			if @Print='1' print '@DayType= ' + cast(@DayType as varchar(max))	

			if @Print='1' print 'Setting PlannedStart & PlannedFinish'
			set @Hours1 = isnull((select datediff(minute,'1/1/2000',StartWork) 
							from TMDailyWorkSchedule with(nolock)
							where Code = @DWS),0)
			set @Hours2 = isnull((select datediff(minute,StartWork,FinishWork) 
							from TMDailyWorkSchedule with(nolock)
							where Code = @DWS),0)
			if @Print='1' print '@Hours1= ' + cast(@Hours1 as varchar(max))			--if 5DAY = 8
			if @Print='1' print '@Hours2= ' + cast(@Hours2 as varchar(max))			--if 5DAY = 8

			set @PlannedStart  = dateadd(minute,@Hours1,@iDate)
			set @PlannedFinish = dateadd(minute,@Hours2,dateadd(minute,@Hours1,@iDate))
			if @Print='1' print '@PlannedStart= ' + cast(@PlannedStart as varchar(max))			
			if @Print='1' print '@PlannedFinish= ' + cast(@PlannedFinish as varchar(max))			
	
			If @DWS IN ('1DAY1S','1DAY2S','1DAY3S','7DAY1S','7DAY2S','7DAY3S')
			Begin
				if @Print='1' print 'manual for security by Hendy'
				set @PlannedStart  = dateadd(minute,30,@PlannedStart)
				set @PlannedFinish = dateadd(minute,30,@PlannedFinish)
				if @Print='1' print '@PlannedStart= ' + cast(@PlannedStart as varchar(max))			
				if @Print='1' print '@PlannedFinish= ' + cast(@PlannedFinish as varchar(max))	
			End
						
			if @Print='1' print 'Setting BeginTolStart & EndTolStart'
			set @Hours1 = isnull((select datediff(minute,'1/1/2000',BeginToleranceStart) 
							from TMDailyWorkSchedule
							where Code = @DWS),0)
			set @Hours2 = isnull((select datediff(minute,BeginToleranceStart,EndToleranceStart) 
							from TMDailyWorkSchedule
							where Code = @DWS),0)
			if @Print='1' print '@Hours1= ' + cast(@Hours1 as varchar(max))	
			if @Print='1' print '@Hours2= ' + cast(@Hours2 as varchar(max))
			set @BeginTolStart = dateadd(minute,@Hours1,@iDate)
			set @EndTolStart = dateadd(minute,@Hours2,@BeginTolStart)
		
			if @Print='1' print '@BeginTolStart= ' + cast(@BeginTolStart as varchar(max))	
			if @Print='1' print '@EndTolStart= ' + cast(@EndTolStart as varchar(max))					
	
			if @Print='1' print 'Setting BeginTolFinish & EndTolFinish'
			set @Hours1 = isnull((select datediff(minute,'1/1/2000',BeginToleranceFinish) 
							from TMDailyWorkSchedule with(nolock)
							where Code = @DWS),0)
			set @Hours2 = isnull((select datediff(minute,BeginToleranceFinish,EndToleranceFinish) 
							from TMDailyWorkSchedule with(nolock)
							where Code = @DWS),0)
			if @Print='1' print '@Hours1= ' + cast(@Hours1 as varchar(max))	
			if @Print='1' print '@Hours2= ' + cast(@Hours2 as varchar(max))
			set @BeginTolFinish = dateadd(minute,@Hours1,@iDate)
			set @EndTolFinish = dateadd(minute,@Hours2,@BeginTolFinish)

			if @Print='1' print '@BeginTolFinish= ' + cast(@BeginTolFinish as varchar(max))	
			if @Print='1' print '@EndTolFinish= ' + cast(@EndTolFinish as varchar(max))		

			if @Print='1' print '@Hours1= ' + cast(@Hours1 as varchar(max))	
			if @Print='1' print '@Hours2= ' + cast(@Hours2 as varchar(max))
				
			set @ActualStart = '1/1/1900'	--@iDate									
			set @ActualFinish = '1/1/1900'	--@iDate

			set @StandardLate = isnull(dateadd(minute,0,@PlannedStart),@iDate)	; 
			set @PlannedWork = datediff(minute,@PlannedStart,@PlannedFinish)	; 
			set @PlannedDayType = isnull(@DayType,'')
			
			if @Print='1'
			begin
			print '@StandardLate= ' + cast(@StandardLate as varchar(max))	
			print '@PlannedWork= ' + cast(@PlannedWork as varchar(max))	
			print '@PlannedDayType= ' + cast(@PlannedDayType as varchar(max))

			print 'Setting Tipe Overtime'
			end
			set @c = 0	; set @c = (select Count(TipeOT) from OTCalendar with(nolock) where 
										Year(CurrentDate) = Year(@iDate) 
										and Month(CurrentDate) = Month(@iDate)
										and Day(CurrentDate) = (@iTgl))
			set @TipeOT = ''
			If @c > 0
			Begin
				set @TipeOT = isnull((select IsNull(TipeOT,'INTERNAL') from OTCalendar with(nolock) where Year(CurrentDate) = Year(@iDate) 
																	and Month(CurrentDate) = Month(@iDate)
																	and Day(CurrentDate) = (@iTgl)),'')
			End
			if @Print='1' print '@TipeOT= ' + cast(@TipeOT as varchar(max))

			select @StartOT	= @iDate
					,@FinishOT	= @iDate
					,@FinishOT	= @iDate
					,@ASO		= @iDate
					,@AFO		= @iDate

			--Adjust Tol
			if @BeginTolFinish < @PlannedStart	set @BeginTolFinish=dateadd(day,1,@BeginTolFinish)
			if @EndTolFinish < @PlannedStart	set @EndTolFinish=dateadd(day,1,@EndTolFinish)


			

			if @Print='1' 
			begin
			print ''
			print '### Finger  Step4b ###'
			print 'Finger Actual = DWS'
			end
			
			if @Plant='1003' and @Periode='201507'			--> kudus bikin jadwal sndiri, nda pake istirahat di bulan puasa
			begin
				set @BeginTolFinish = dateadd(hour,-1,@BeginTolFinish)
				set @PlannedFinish = dateadd(hour,-1,@PlannedFinish)
			end

			declare @EndTolStartIN datetime	--> biar cm ambil finger sblm jam 12 malam / 0 pagi
			if @EndTolStart > @iDateBesok
			begin
				set @EndTolStartIN = @iDateBesok
			end
			else
			begin
				set @EndTolStartIN = @EndTolStart
			end

			set @ActualStart = isnull((
			select min(CurrentDateTime) from #tr_finger where
				PersonnelNo=@Personnelno and 
				CurrentDateTime between @BeginTolStart and @EndTolStartIN
			),'1/1/1900')
			set @ActualStart = isnull(@ActualStart,'1/1/1900')
			
			if @Print='1' print 'select min(CurrentDateTime) from #tr_finger where personnelno='''+@Personnelno+''' and CurrentDateTime between '''+CONVERT(varchar(20), @BeginTolStart, 120)+''' and '''+CONVERT(varchar(20), @EndTolStartIN, 120)+''' '
			if @Print='1' print '@ActualStart= ' + cast(isnull(@ActualStart,'1/1/1900') as varchar(max))

			
			set @ActualFinish = isnull((
			select max(CurrentDateTime) from #tr_finger where
				PersonnelNo=@Personnelno and 
				CurrentDateTime between @BeginTolFinish and @EndTolFinish 
			),'1/1/1900')
			set @ActualFinish = isnull(@ActualFinish,'1/1/1900')
			
			if @Print='1' print 'select max(CurrentDateTime) from #tr_finger where personnelno='''+@Personnelno+''' and CurrentDateTime between '''+CONVERT(varchar(20), @BeginTolStart, 120)+''' and '''+CONVERT(varchar(20), @EndTolFinish, 120)+''' '
			if @Print='1' print '@ActualFinish= ' + cast(isnull(@ActualFinish,'1/1/1900') as varchar(max))


			
			--181115 Anna : 13393 direktur supply chain, jadi seperti pak eko, lukas, toto tp dia finger hehehe :) sama bu aliki dipandaan jkg suruh daftarin finger
			--201020 Nurul: 13393 Mohon bantuannya untuk mengotomatisasikan absensi fingerprint Mengingat administrasi penggajian BOD terpisah dari HRIS
			--if @cLevel in ('7','8') and @personnelno not in ('13393')
			if @cLevel in ('7','8') 
			begin
				--if @DWS in ('5DAY','1DAY','5DAYJ','M0800-1700','M0800-1730','M0700-1600','M0700-1630')
				--begin
					--select @ActualStart=@iDate + ' 08:00:00',@ActualFinish=@iDate+ ' 17:00:00'
					--if @DayofWeek=6 
					--begin
					--	select @ActualStart=@iDate + ' 08:00:00',@ActualFinish=@iDate+ ' 17:30:00'
					--end
					select @ActualStart=@PlannedStart,@ActualFinish=@PlannedFinish
				--end
				
			end

			-- ==================== TANPA JADWAL ====================
			--if @sDWSmanual <> '1'
			if @DWS = 'INOUT'
			begin
				if @Print='1' 
				begin
				print 'CEK INOUT'
				print 'Actual Start Finish berdasakan IN OUT saja , tdk ada denda telat'
				print 'Actual IN = '+ cast(convert(varchar(2),@ActualStart,108) as varchar(10))
				end
						set @ActualStart = isnull((
						select min(CurrentDateTime) from #tr_finger where
							PersonnelNo=@Personnelno and 
							CurrentDateTime between @iDate and dateadd(hour,1,@iDateBesok)	--23/5/2015 00:00 - 24/5/2015 01:00
							and CheckType = 'IN'
						),'1/1/1900')
						set @ActualFinish = isnull((
						select max(CurrentDateTime) from #tr_finger where
							PersonnelNo=@Personnelno and 
							CurrentDateTime between @iDate and dateadd(hour,8,@iDateBesok)	--23/5/2015 00:00 - 24/5/2015 08:00
							and CheckType <> 'IN'
						),'1/1/1900')
						
				if @Print='1' 
				begin
				print '@ActualStart= ' + cast(isnull(@ActualStart,'1/1/1900') as varchar(max))
				print '@ActualFinish= ' + cast(isnull(@ActualFinish,'1/1/1900') as varchar(max))
				print 'datediff = '+cast(datediff(minute,@ActualStart,@ActualFinish) as varchar(5))
				print '@DWS INOUT = ' + @DWS
				end
			end

			-- ==================== EXPEDISI ====================
			if @DWS = '7DAY1E' 
			begin		-- 170815 Bu Jujuk mnt tolong dirubah, kalau tdk ada IN terbaca tdk masuk
				if @Print='1' print 'Khusus 7DAY1E [Expedisi]'
				set @ActualStart = isnull((
				select min(CurrentDateTime) from #tr_finger where
					PersonnelNo=@Personnelno and 
					CurrentDateTime between @BeginTolStart and @EndTolStartIN and
					CheckType in ('IN','I')
				),'1/1/1900')
				set @ActualStart = isnull(@ActualStart,'1/1/1900')
				if @Print='1' print '@ActualStart= ' + cast(isnull(@ActualStart,'1/1/1900') as varchar(max))

				set @ActualFinish = isnull((
				select max(CurrentDateTime) from #tr_finger where
					PersonnelNo=@Personnelno and 
					CurrentDateTime between @BeginTolFinish and @EndTolFinish and
					CheckType not in ('IN','I')
				),'1/1/1900')
				if @Print='1' print '@ActualFinish= ' + cast(isnull(@ActualFinish,'1/1/1900') as varchar(max))
			end	


				
			--MinuteLate&Work
			set @MinuteLate = 0;	set @MinuteWork = 0

			begin try	
				set @MinuteLate = isnull(datediff(minute,@StandardLate,@ActualStart),0)
			end try
			Begin Catch
				set @MinuteLate = 0
			End Catch
			begin try	
				set @MinuteWork = isnull(datediff(minute,@ActualStart,@ActualFinish),0)
			end try
			Begin Catch
				set @MinuteWork = 0
			End Catch
			--print '@MinuteWork2= ' + cast(@MinuteWork as varchar(max))
			if (@ActualStart='1/1/1900')
			begin
				set @MinuteLate = 0
			end 
			if (@ActualStart='1/1/1900') and (@ActualFinish<>'1/1/1900')
			begin
				set @MinuteWork = 0
			end 

			if (@ActualStart='1/1/1900') and (@ActualFinish='1/1/1900')
			begin
				set @MinuteWork = 0
			end


			----260313 error handling biar tidak error Arithmetic overflow 
			--if @MinuteLate < -60000000 set @MinuteLate=0
			--if @MinuteWork < -60000000 set @MinuteWork=0


			
			
			if @Print='1' 
			begin
			print '@MinuteLate= ' + cast(@MinuteLate as varchar(max))
			print '@MinuteWork= ' + cast(@MinuteWork as varchar(max))
			print ''
			print '### Deduction  Step4c ###'
			end
			
			Declare @dCode varchar(4),
				@dNama varchar(100),
				@dNilai1 int,
				@dNilai2 int
			/*Membaca data dbo.PADeduction dengan kode awalan 1% [Keterlambatan]
			161201 
			awas ada rumus paksa spPACreateCurrentPayment10 bagian Hitung Denda Keterlambatan 
			 1. If @EEGroup IN ('OUTS','MAGA') and @EESubgroup IN ('PRD1','PRD2','PRD3') set [W090] = 0
			 2. If @B090 = 0 set [W090] = 0
			kl di sp ini ada 9 baris @LevelLate
			161203 request Yosephin CTR, acc pak Surono, maka KRYW n KTRK kena potongan absensi
			*/

			
			-- 180303 Aliki RFC Denda Keterlambatan berlaku untuk semua di TM50, tp yg masuk ke potongan absensi PL50 berdasarkan PADeduction20
			set @LevelLate = 'LLLLL'
			if  @MinuteLate > 0
			begin
				set @LevelLate = isnull((select Nama from #tr_deduction where @MinuteLate > Nilai1 and @MinuteLate < Nilai2 ),'LLLLL')
			end
			


			if @Print='1' 
			begin
			print '@LevelLate= ' + cast(@LevelLate as varchar(max))
			print ''
			print '### Absences Step4d ###'
			end
			
			declare	@AbsReport varchar(10),
					@AbsDT varchar(10)
			set @AbsReport = isnull((select top 1 AbsRpt from #tr_abs with(nolock) where @iDate >= ValidFrom and @iDate <= EndDate ) ,'')
			set @AbsDT = isnull((select top 1 AbsDT from #tr_abs with(nolock) where @iDate >= ValidFrom and @iDate <= EndDate) ,'')
			
			if @Print='1' 
			begin
			print '@AbsReport= ' + cast(@AbsReport as varchar(max))
			print '@AbsDT= ' + cast(@AbsDT as varchar(max))
			print ''
			print '### Attendances Step4e ###'
			select AtnRpt,AtnDT from #tr_atn with(nolock) where @iDate >= ValidFrom and @iDate <= EndDate
			end
			
			declare	@AtnReport varchar(10),
					@AtnDT varchar(10)
			set @AtnReport = isnull((select top 1 AtnRpt from #tr_atn with(nolock) where @iDate >= ValidFrom and @iDate <= EndDate ) ,'')
			set @AtnDT = isnull((select top 1 AtnDT from #tr_atn with(nolock) where @iDate >= ValidFrom and @iDate <= EndDate) ,'')
			
			if @Print='1' 
			begin
			print '@AtnReport= ' + cast(@AtnReport as varchar(max))
			print '@AtnDT= ' + cast(@AtnDT as varchar(max))
			print ''
			print '### Overtime Step4f ###'
			end
			
			declare @JmlOvertime int,
					@TipeOvertime varchar(50),
					@StatusOvertime varchar(50),
					@FinalActionOT varchar(50),
					@RasioOvertime decimal(18,2)

			
			select @JmlOvertime=0,@TipeOvertime='',@StatusOvertime='',@StartOT=@iDate,@FinishOT=@iDate,@ASO=@iDate,@AFO=@iDate,@FinalActionOT=''
			select top 1 @JmlOvertime=HoursOT,@TipeOvertime=Overtimetype,@StatusOvertime=OvertimeStatus,@StartOT=StartOT,@FinishOT=FinishOT,@ASO=ActualStart,@AFO=ActualFinish,@FinalActionOT=FinalAction from #tr_ot with(nolock) where 
				convert(char(8),ValidFrom,112)=convert(char(8),@iDate,112)
			select @JmlOvertime=isnull(@JmlOvertime,0),@TipeOvertime=isnull(@TipeOvertime,''),@StatusOvertime=isnull(@StatusOvertime,''),@StartOT=isnull(@StartOT,@iDate),@FinishOT=isnull(@FinishOT,@iDate),@ASO=isnull(@ASO,@iDate),@AFO=isnull(@AFO,@iDate),@FinalActionOT=isnull(@FinalActionOT,'')
			
			--ambil nilai dari OTCalendar
			set @RasioOvertime = isnull((select IsNull(IndexOT,0) from OTIndex with(nolock) where 
									TipeOT = UPPER(@TipeOvertime) and JamKe = @JmlOvertime),0)
									
			if @Print='1' 
			begin						
			print '@JmlOvertime= ' + cast(@JmlOvertime as varchar(max))
			print '@TipeOvertime= ' + cast(@TipeOvertime as varchar(max))	
			print '@StatusOvertime= ' + cast(@StatusOvertime as varchar(max))
			print '@StartOT= ' + cast(@StartOT as varchar(max))
			print '@FinishOT= ' + cast(@FinishOT as varchar(max))
			print '@ASO= ' + cast(@ASO as varchar(max))
			print '@AFO= ' + cast(@AFO as varchar(max))
			print '@FinalActionOT= ' + cast(@FinalActionOT as varchar(max))
			print '@RasioOvertime= ' + cast(@RasioOvertime as varchar(max))
	
			print ''
			print '### Report Mapping Step4g ###'
			end
			
			declare @IntRpt10 int
			set @IntRpt10 = -10												-- X

			if @DWS = 'REST'			set @IntRpt10 = 7					-- MI
			if @DWS = 'OFF'				set @IntRpt10 = 8					-- OFF
			if @DWS = 'DAYOFF'			set @IntRpt10 = 26					-- HB
			if @DWS = 'UNDEFINITION'	set @IntRpt10 = -9					-- 

			if @Print='1' 
			begin
			print '@IntRpt10 manual if Depo @MinuteWork > 1 ' + cast(convert(varchar(8),@iDate,112) as varchar(max))
			print '@Plant = ' + cast(@Plant as varchar(max))
			print '@MinuteWork = ' + cast(isnull(@ActualStart,'1/1/1900') as varchar(max))
			
			print 'Masuk atau @IntRpt10 = 5'
			end
			/* Normal (selain INOUT)
			*/
			if @DWS <> 'INOUT'
			begin
				if @MinuteWork > 0 and isnull(@ActualStart,'1/1/1900')	not like '00:00:00'
				begin	
					set @IntRpt10 = 5												-- .
				end
			end
			
			
			/* khusus INOUT
			*/
			if @DWS = 'INOUT' 
			begin	
				if isnull(@ActualFinish,'1/1/1900') > isnull(@ActualStart,'1/1/1900')  and datediff(minute,@ActualStart,@ActualFinish) >= 300
				begin
					if (isnull(@ActualStart,'1900-01-01 00:00:00') <> '1900-01-01 00:00:00' AND isnull(@ActualFinish,'1900-01-01 00:00:00') <> '1900-01-01 00:00:00')
					begin
						set @IntRpt10 = 5												-- .
					end
				end
			end
			
			--20150623 nurul:minta cabang offline kl in aja dianggap masuk
			--if @Plant in (
			--			  -- '1000','1001',														-- 190730 disable ,anna ok , bu jujuk ok
			--			  -- '1007','1008','1013','1014',										-- 160618 krn sdh online 
			--			  '2000','2007','2015','2019','2024','2025','2026',
			--			  '2027','2028','2029','2030','2031','2032','2033','2034',
			--			  '2035','2036','2037','2038','2039','2040','2041','2042','2043',
			--			  '2001','2002','2003','2004','2026'									-- 150115 anggi: HR Muhammad, Baliwerti, Jemursari , Mojokerto. dibuat ky DP gedangan --150126 diaktifkan lagi biar anggi mudah ngeceknya
			--			)
			--	and ABS(@MinuteWork) > 0 and isnull(@ActualStart,'1/1/1900')	not like '00:00:00'		
			--begin
			--	set @IntRpt10 = 5												-- .	
			--end
			-- 190730 disable ,anna ok , bu jujuk ok, tika ok
					
			/* special u. ekspedisi rumus dr m hendy
			masi blm jelas buat apa ?, kayanya kl cek in jam brp aja, trus cek out antara jam 14.30-16.30  bisa dianggap masuk
			190731	1004 ifdoi tdk pernah pakai 7DAY1E jd bs dihapus
			*/
			if @Print='1' print '@IntRpt10 manual if 7DAY1E ' + cast(convert(char(8),@iDate,112) as varchar(max))
			if @DWS in ('7DAY1E') --and @Plant in ('1001','1002','1003','1005','1006','1007','1008','1009','1010','1011','1012','1013','1014','1015','1016','1017','1018','1019','1020','1021','1022') and Cast(@IntRpt10 as varchar(5)) not in ('7','8','26','-9')	--not in minggu,off,HB,hari blm msk kerja
				and Convert(char(8),isnull(@ActualStart,'1/1/1900'),108) not like '00:00:00'
			begin
				set @IntRpt10 = 5												-- .
			end

			/* 190731	ada temuan dr pak paulus kl bu jujuk / hrd cabang bs pakai jadwal ini sehingga sharusnya ada pot.telat jd tdk telat
						jd ak proteksi hanya Driver dan Kernet saja yg bisa pakai jadwal ini
			*/

			if @DWS in ('7DAY1E') 	-- and @Section not in ('Driver','Kernet')
			begin
				if (@Section like '%Driver%' OR @Section like '%Kernet%')
				begin
					if @Print='1' print 'Driver Kernet jadi boleh pake 7DAY1E'
					if @Print='1' print @IntRpt10
				end
				else
				begin
					if @Plant='1001' and @Periode in ('201908','201909')	
					begin
						if @Print='1' print 'Dispensasi periode 201909 masi boleh'
						-- 190822 P.Yastaka Telp pake hp bu Jujuk minta 7DAY1E di aktifkan lg , bulan 9 ingetin diaktifin lagi
						-- 190926 P.Yastaka WA : Dikarenakan penjadwalan kerja di plant Pdn yg masih belum rapi, maka ada keterbatasan waktu admin HR untuk menyelesaikan sampai detik terakhir payroll. Oleh karena itu mohon dibukakan akses 7Day1E untuk mencegah karyawan tidak ter transfer gajinya. Terimakasih Cc: pak Hendra, pak Eko, pak Lukas, pak Saiful.				
					end
					else
					begin
						if @Print='1' print 'Eh ini bukan Driver Kernet nda boleh pake 7DAY1E'
						set @IntRpt10 = -10		
						if @Print='1' print '@IntRpt10= ' + cast(@IntRpt10 as varchar(max))									-- X
					end
				end
			end
			
			--190814	paulus , disable rumus paksa jika @jmlovertime > 0 maka @intrpt10=5, krn nnti denda / pot mangkir tdk keluar
			--if @JmlOvertime > 0 and @Plant in ('1001','1002','1003','1004','1005','1006','1007','1008','1009','1010','1011','1012','1013','1014','1015','1016','1017','1018','1019','1020','1021','1022') and Cast(@IntRpt10 as varchar(5)) not in ('7','8','26','-9')
			--begin
			--	if @Print='1' print '@JmlOvertime'
			--	if @Print='1' print @JmlOvertime

			--	set @IntRpt10 = 5												-- .
			--end		

			-- 190820	paulus, 13184 tg 20190816 5DAYJ plg e 16:03 kok dianggap . ?
			if @DWS not in ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION')
			begin
				--if @plant not in ('1015')
				--begin
					if @PlannedFinish > @ActualFinish	set  @IntRpt10 =-10	
				--end
				--else
				--begin
				--	if @DWS='5DAYJ'
				--	begin
				--		if @PlannedFinish > @ActualFinish	set  @IntRpt10 =-10													-- X
				--	end
				--end
				

				--if @PlannedFinish > @ActualFinish	set  @IntRpt10 =-10	

				----190820 Bu Jujuk 68256 tgl 25 kok L1 pdhl nda ada OUT nya 
				--print 'Bu Jujuk 68256 tgl 25 kok L1 pdhl nda ada OUT nya '
				--if isnull(@ActualFinish,'01/01/1900')='01/01/1900' set  @IntRpt10 =-10	
				--print @ActualFinish
			end
			
			if @Print='1' 
			begin
			print '@IntRpt10= ' + cast(@IntRpt10 as varchar(max))
			print '@ActualStart= ' + cast(Convert(char(8),isnull(@ActualStart,'1/1/1900'),108) as varchar(max))
			print '@ActualFinish= ' + cast(Convert(char(8),isnull(@ActualFinish,'1/1/1900'),108) as varchar(max))

			end

			--190912	Mdn_rifa : kok 721x72 tgl 11.09.2019 finger jam  07:17 tp nda finger pulang = L2 seharusnya kan X
			declare @AF8 char(8)
			select @AF8=Convert(char(8),isnull(@ActualFinish,'1/1/1900'),112)

			if @Divisi in('Marketing','Sales')
			begin
				--190917 Anna : 12428 tgl 2 sept telat 08.10 tp tdk muncul L1 ,Dan masih banyak lg ..,Krn rata2 sales & marketing kan gk balik ke kantor ... mengingat jarak mereka gk memungkinkan u/ balik u/ absen out, Apa yg harus aku buat biar mereka muncul potongan telatnya .. ?, Aku gk mau mereka diinput attandances lupa Out ..Enak donk mereka bisa dtg telat terus aja dan gk kepotong .. 😅 Ini mau cutoff ... habis diubah2 rumuse malah ribet Pak .. Enak yg kmrn ..
				if @LevelLate = 'L1' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') set @IntRpt10 = 1	-- L1
				if @LevelLate = 'L2' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') set @IntRpt10 = 2	-- L2
				if @LevelLate = 'L3' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') set @IntRpt10 = 3	-- L3
				if @LevelLate = 'L4' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') set @IntRpt10 = 4	-- L4
			end
			else
			begin
				if @LevelLate = 'L1' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') and @AF8<>'19000101' set @IntRpt10 = 1	-- L1
				if @LevelLate = 'L2' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') and @AF8<>'19000101' set @IntRpt10 = 2	-- L2
				if @LevelLate = 'L3' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') and @AF8<>'19000101' set @IntRpt10 = 3	-- L3
				if @LevelLate = 'L4' and @DWS NOT IN ('7DAY1E','REST','DAYOFF','OFF','UNDEFINITION') and @AF8<>'19000101' set @IntRpt10 = 4	-- L4
			end

			
			if @AbsReport = 'CP'			set @IntRpt10 = 11					-- C
			if @AbsReport = 'SD'			set @IntRpt10 = 12					-- S
			if @AbsReport = 'DI'			set @IntRpt10 = 13					-- DIS
			if @AbsReport = 'DL'			set @IntRpt10 = 14					-- D
			if @AbsReport = 'IJ'			set @IntRpt10 = 15					-- I
			if @AbsReport = 'MA'			set @IntRpt10 = -10					-- X

			--if @AtnReport = 'AB' and @LevelLate = 'LLLLL'	set @IntRpt10 = 21	-- ..		-- 190914	Anna u kasus 190912  721x72 tgl 11 kl dikasi lupa absen nda bisa krn ybs L2 (kondisi @LevelLate='LLLLL' ditolak) , jd kondisi tsb aku hapus biar bs lupa absen
			if @AtnReport = 'AB' 			set @IntRpt10 = 21					-- ..
			if @Print='1' print '@IntRpt10 lupa absen= ' + cast(@IntRpt10 as varchar(max))
			if @AtnReport = 'LA'			set @IntRpt10 = 22					-- L0
			if @AtnReport = 'PL' and @LevelLate = 'LLLLL'	set @IntRpt10 = 23	-- P		-- 190918	Anna 13660 tgl 14 In = 08:08 Out = 11:46 Ini tdk bisa diattandances pulang awal , apakah sdh ada proteksi perihal 4jam kerja ya ? jwb blm krn ada proteksi kl ada telat nda bisa input P, aku hapus proteksinya ?
			--if @AtnReport = 'PL'			set @IntRpt10 = 23					-- P		-- 190918	Anna nda jadi tetep pake rumus lama , biar tetep terbaca telat e
			--190918	Anna 11025 tgl 14 telat >20mnt tp nda finger out, pingin L3 jangan .. , akhirnya di attendance ditambahin L1,L2,L3
			if @AtnReport = 'L1' and @LevelLate='L1'	set @IntRpt10=1			-- L1
			if @AtnReport = 'L2' and @LevelLate='L2'	set @IntRpt10=2			-- L2
			if @AtnReport = 'L3' and @LevelLate='L3'	set @IntRpt10=3			-- L3
			if @AtnReport = 'L1' and @LevelLate not in ('L1','L2','L3')	set @IntRpt10=1			-- L1
			if @AtnReport = 'L2' and @LevelLate not in ('L1','L2','L3')	set @IntRpt10=2			-- L2
			if @AtnReport = 'L3' and @LevelLate not in ('L1','L2','L3')	set @IntRpt10=3			-- L3

			if @Print='1' print '@IntRpt10= ' + cast(@IntRpt10 as varchar(max))

			/*	151112 aturan baru Lukas :
				u kryw baru sebelum masuk ,hari libur juga dipotong
				151113 sesuai discuss dgn team hrd aturan baru tdk dipakai,ttp pakai aturan lama
			--if @iDate < @TglMasuk			set @IntRpt10 = -10					-- X
				190709 RFC Rubah Rumus Payroll, <TglMasuk dan >=TglResign selain Minggu(MI) dibuat X
			*/
			if @iDate < @TglMasuk and @IntRpt10 <> (7) and DATEPART(dw,@iDate)<>1		-- MI
			begin
				set @IntRpt10 = -10							-- X
			end
			if @iDate >= @TglKeluar and @IntRpt10 <> (7) and DATEPART(dw,@iDate)<>1	-- MI
			begin
				set @IntRpt10 = -10							-- X
			end

			if @Print='1' 
			begin
			print '@IntRpt10 kl ? ' + cast(@iDate as varchar(max))
			print '@MinuteWork= ' + cast(@MinuteWork as varchar(max))
			print '@DWS= ' + cast(@DWS as varchar(max))
			end
			if @DWS in ('REST','OFF','DAYOFF','UNDEFINITION') and ABS(@MinuteWork) >= 1  set  @IntRpt10 = 27				--?
			if @Print='1' print '@IntRpt10= ' + cast(@IntRpt10 as varchar(max))

			
			if @Print='1' print '# FINAL UPDATE ' 
			if @Print='1' print '@iDate ='+convert(varchar,@iDate,103)
			if @Print='1' print '@DWS ='+isnull(@DWS,'') 
			if @Print='1' print '@PlannedStart ='+convert(varchar,@PlannedStart,103)
			if @Print='1' print '@PlannedFinish ='+convert(varchar,@PlannedFinish,103)
			
			if @Print='1' print '>update Workschedule ke #tr1 '

			--if @Print='1' 
			
			update #tr1 set DailyWS = @DWS, 
					PlannedStart = @PlannedStart,
					PlannedFinish = @PlannedFinish,
					BeginTolStart = @BeginTolStart,
					EndTolStart = @EndTolStart,
					BeginTolFinish = @BeginTolFinish,
					EndTolFinish = @EndTolFinish,
					ActualStart = isnull(@ActualStart,'1/1/1900'),
					ActualFinish = isnull(@ActualFinish,'1/1/1900'),
					MinuteLate = @MinuteLate,
					MinuteWork = @MinuteWork,
					PlannedWork=@PlannedWork,
					PlannedDayType=@PlannedDayType,
					LevelLate=@LevelLate,
					AbsReport = @AbsReport,
					AbsDT = @AbsDT,
					AtnReport = @AtnReport,
					AtnDT = @AtnDT,
					TipeOvertime = @TipeOT,
					JmlOvertime=@JmlOvertime,
					RasioOvertime=@RasioOvertime,
					StartOT= @StartOT,	FinishOT = @FinishOT,
					ASO=@ASO,			AFO =@AFO,	FinalActionOT=@FinalActionOT,
					IntRpt10=@IntRpt10
			where ValidFrom = @iDate
			


			if @Print='1' print 'next @i'
			set @i = (@i + 1)
			set @iDate = Dateadd(day,1,@iDate)
		end

		
		if @mode in ('step5','step6' )
		begin
			if @Print='1' 
			begin
			print ''
			print '#####################################'
			print '>Step5 : update all row              '
			print '#####################################'
			print ''
			print '### Summary ###'
			end
			Declare @JmlL1 int,
					@JmlL2 int,
					@JmlL3 int,
					@JmlL4 int,
					@PotL1 money,
					@PotL2 money,
					@PotL3 money,
					@PotL4 money
			Declare @JmlCuti int,
					@JmlMangkir int,
					@JmlDinas int,
					@JmlIjin int,
					@JmlDispensasi int,
					@JmlSakit int,
					@JmlMasuk int
			Declare @JmlAbsenManual int,
					@JmlDispensasiLate int,
					@JmlPulangAwal int
			select @JmlL1=0,@JmlL2=0,@JmlL3=0,@JmlL4=0 
			select @JmlL1=count(1) from #tr1 with(nolock) where  
							PersonnelNo = @PersonnelNo and IntRpt10 = 1
			select @JmlL2=count(1) from #tr1 with(nolock) where  
							PersonnelNo = @PersonnelNo and IntRpt10 = 2
			select @JmlL3=count(1) from #tr1 with(nolock) where  
							PersonnelNo = @PersonnelNo and IntRpt10 = 3
			select @JmlL4=count(1) from #tr1 with(nolock) where  
							PersonnelNo = @PersonnelNo and IntRpt10 = 4
			select @JmlL1=isnull(@JmlL1,0),@JmlL2=isnull(@JmlL2,0),@JmlL3=isnull(@JmlL3,0),@JmlL4=isnull(@JmlL4,0) 				

			if @Print='1' 
			begin
			print '@JmlL1 = ' + cast(@JmlL1 as varchar(max))
			print '@JmlL2 = ' + cast(@JmlL1 as varchar(max))
			print '@JmlL3 = ' + cast(@JmlL1 as varchar(max))
			print '@JmlL4 = ' + cast(@JmlL1 as varchar(max))
			end
		
			select @PotL1=0,@PotL2=0,@PotL3=0,@PotL4=0 
			--220202	tambah PADeduction10 kolom Comp
			select @PotL1=IsNull(FixRate,0) from PADeduction10 with(nolock) where Comp=@Comp and PersonnelArea = @Plant and Nama = 'L1'
			select @PotL2=IsNull(FixRate,0) from PADeduction10 with(nolock) where Comp=@Comp and PersonnelArea = @Plant and Nama = 'L2'
			select @PotL3=IsNull(FixRate,0) from PADeduction10 with(nolock) where Comp=@Comp and PersonnelArea = @Plant and Nama = 'L3'

			select @PotL1=isnull(@PotL1,0),@PotL2=isnull(@PotL2,0),@PotL3=isnull(@PotL3,0)

			select @JmlCuti=0,@JmlSakit=0,@JmlDispensasi=0,@JmlDinas=0,@JmlIjin=0,@JmlMangkir=0,@JmlMasuk=0,@JmlAbsenManual=0,@JmlDispensasiLate=0,@JmlPulangAwal=0
			select @JmlCuti=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 11
			select @JmlSakit=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 12
			select @JmlDispensasi=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 13
			select @JmlDinas=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 14
			select @JmlIjin=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 15
			select @JmlMangkir=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = -10
			select @JmlMasuk=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 5
			select @JmlAbsenManual=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 21
			select @JmlDispensasiLate=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 22
			select @JmlPulangAwal=count(1) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and IntRpt10 = 23
			select @JmlCuti=isnull(@JmlCuti,0),@JmlSakit=isnull(@JmlSakit,0),@JmlDispensasi=isnull(@JmlDispensasi,0),@JmlDinas=isnull(@JmlDinas,0),@JmlIjin=isnull(@JmlIjin,0),@JmlMangkir=isnull(@JmlMangkir,0),@JmlMasuk=isnull(@JmlMasuk,0),@JmlAbsenManual=isnull(@JmlAbsenManual,0),@JmlDispensasiLate=isnull(@JmlDispensasiLate,0),@JmlPulangAwal=isnull(@JmlPulangAwal,0)
							
			--untuk perhitungan sum rasio overtime
			Declare @JmlRasioOT decimal(18,2)
			set @JmlRasioOT = isnull((select sum(RasioOvertime) from #tr1 with(nolock) 
							where PersonnelNo = @PersonnelNo and RasioOvertime > 0),0)


			Update #tr1  with(updlock)
			set JmlL1 = @JmlL1, JmlL2 = @JmlL2, JmlL3 = @JmlL3, JmlL4 = @JmlL4,
				FeeLate = (@JmlL1*@PotL1) + (@JmlL2*@PotL2) + (@JmlL3*@PotL3),
				JmlCuti = @JmlCuti, JmlSakit = @JmlSakit, JmlIjin = @JmlIjin, JmlDispensasi = @JmlDispensasi,
				JmlDinas = @JmlDinas, JmlMangkir = @JmlMangkir, 
				JmlMasuk = (@JmlMasuk + @JmlL1 + @JmlL2 + @JmlL3 + @JmlL4 + @JmlAbsenManual + @JmlDispensasiLate + @JmlPulangAwal),
				JmlRasioOT = @JmlRasioOT,
				Divisi = @Divisi, Dept = @Dept, 
				Section = @Section, Title = @Title,
				GroupKerja = @GroupKerja
			from #tr1
			where PersonnelNo = @PersonnelNo
		
			--select * from #tr1
			set @msg = 'Process TM ' + @PersonnelNo + ' 90%'
		end
		
	
		if @mode in ('step6' )
		begin
			if @Print='1' 
			begin
			print ''
			print '#####################################'
			print '>Step6 : update #tr1 -> TMPersonnel  '
			print '#####################################'
			end

			
			set @c = (select count(1) from TMPersonnel with(nolock) where
					PersonnelNo=@PersonnelNo and ValidFrom between @VF and @ED )
			if @Print='1' print '@c= ' + cast(@c as varchar(max))
			if @c > 0
			begin
				if @Print='1' print 'delete'
				delete TMPersonnel where
					PersonnelNo=@PersonnelNo and ValidFrom between @VF and @ED 
			end
			
			if @UserHR='ADITEST' select * from #tr1 

			--200902	tm50 citeureup yosephin knp ada yg resign pdhl sdh beda bulan
			declare @PeriodeKeluarPy char(6)
			select @PeriodeKeluarPy=convert(char(6),dateadd(month,2,isnull(@TglKeluarPy,'2900-01-01')),112)

			if @Periode < @PeriodeKeluarPy
			begin
				if @Print='1' print 'insert'
				if @Print='1' select src='insert',* from #tr1 

				--if @UserHR='ADITEST'
				--begin
				--	EXEC tempdb..sp_help 'TMPersonnel';

				--	EXEC tempdb..sp_help '#tr1';
				--end

				insert into TMPersonnel with(rowlock) (PersonnelNo,ValidFrom,EndDate,WorkSchedule,EEGrouping,PAGrouping ,Comp,Plant,PersonnelArea,EEGroup,EESubgroup,Crtd,Crby,Chgd,Chby,Status,DailyWS,PlannedStart,PlannedFinish,BeginTolStart,EndTolStart,BeginTolFinish,EndTolFinish,ActualStart,ActualFinish,StandardLate,MinuteLate,MinuteWork,PlannedWork,PlannedDayType,LevelLate,AbsReport,AbsDT,AtnReport,AtnDT,FirstName,IntRpt10,JobKey,OrgKey,JmlL1,JmlL2,JmlL3,JmlL4,JmlCuti,JmlMangkir,JmlDinas,JmlIjin,JmlSakit,JmlMasuk,TipeOvertime,JmlOvertime,RasioOvertime,FeeLate,JmlDispensasi,JmlRasioOT,StatusOvertime,StartOT,FinishOT,ASO,AFO,FinalActionOT,Divisi,Dept,Section,Title,GroupKerja) 
					select PersonnelNo,ValidFrom,EndDate,WorkSchedule,EEGrouping,PSAGrouping,Comp,Plant,PersonnelArea,EEGroup,EESubgroup,Crtd,Crby,Chgd,Chby,Status,DailyWS,PlannedStart,PlannedFinish,BeginTolStart,EndTolStart,BeginTolFinish,EndTolFinish,ActualStart,ActualFinish,StandardLate,MinuteLate,MinuteWork,PlannedWork,PlannedDayType,LevelLate,AbsReport,AbsDT,AtnReport,AtnDT,FirstName,IntRpt10,JobKey,OrgKey,JmlL1,JmlL2,JmlL3,JmlL4,JmlCuti,JmlMangkir,JmlDinas,JmlIjin,JmlSakit,JmlMasuk,TipeOvertime,JmlOvertime,RasioOvertime,FeeLate,JmlDispensasi,JmlRasioOT,StatusOvertime,StartOT,FinishOT,ASO,AFO,FinalActionOT,Divisi,Dept,Section,Title,GroupKerja from #tr1 

			end

			set @msg = 'Process TM ' + @PersonnelNo + ' 100% completed'
			
		end
		
		if @mode in ('step7' )
		begin
			select * from #tr_WS
			if @Print='1' print 'select * from #tr1' 
			select * from #tr1 
			if @Print='1' print 'end select'	
		
		end
		
		if @Print='1' select @msg


	end --if @TMstatus >0
	
	set @cekfinish=getdate()
	if @Print='1' print 'cek waktu : '+cast(datediff(millisecond,@cekstart,@cekfinish) as varchar(10)) + ' millisecond'
	
end

/*

Exec spTMCreatePersonnelv2 '3112244','202602','VEL','step5','1'
Exec spTMCreatePersonnelv2_180917backup '81216','201809','VEL','step5','1'

select * from paeom where
--update paeom set periode='201708' where
module='TM' and plant='2060'

select * from tmpersonnel where
personnelno='11734' and validfrom between '2016-12-23' and '2017-01-22'
select * from trterimadata where
personnelno='11625'

set dateformat dmy
Exec spTMCreatePersonnelv2 '11625','202101','VEL','step6','1'

insert into tmpersonnel values
('11625', '2016-05-23 00:00:00.000','2016-05-30 00:00:00.000','10046','NORM','REGION1','0001','1000','1000',					'KRYW','BLAN',	'2016-06-09 14:22:59.187','VEL','2016-06-09 14:22:59.187','VEL','1','1DAY','2016-05-23 08:00:00.000','2016-05-23 13:00:00.000','2016-05-23 03:00:00.000','2016-05-23 10:00:00.000',		'2016-05-23 12:00:00.000','2016-05-23 20:00:00.000','2016-05-23 07:54:36.000','2016-05-23 13:16:55.000','2016-06-09 14:22:59.187',-6,			322,			300,	'WORKPAID',		'LLLLL',												'Aditya Gunantoro',5,			'SGP STAFF','SARIGUNA PRIMATIRTA, PT',1,0,0,0,0,11,0,0,1,13,'',0,0.00,5000,0,0.00,'INTERNAL','2016-05-23 00:00:00.000','2016-05-23 00:00:00.000','2016-05-23 00:00:00.000','2016-05-23 00:00:00.000','Keuangan','IT','Developer','Staff')
	
PersonnelNo	ValidFrom				EndDate				WorkSchedule	EEGrouping	PSAGrouping	Comp	Plant	PersonnelArea	EEGroup	EESubgroup	Crtd	Crby	Chgd	Chby							Status	DailyWS	PlannedStart			PlannedFinish				BeginTolStart				EndTolStart					BeginTolFinish				EndTolFinish				ActualStart				ActualFinish			StandardLate				MinuteLate	MinuteWork	PlannedWork	PlannedDayType	LevelLate	AbsReport		AbsDT	AtnReport	AtnDT	FirstName			IntRpt10	JobKey		OrgKey					JmlL1	JmlL2	JmlL3	JmlL4	JmlCuti	JmlMangkir	JmlDinas	JmlIjin	JmlSakit	JmlMasuk	TipeOvertime	JmlOvertime	RasioOvertime	FeeLate	JmlDispensasi	JmlRasioOT	StatusOvertime	StartOT	FinishOT	ASO	AFO	FinalActionOT	Divisi	Dept	Section	Title	GroupKerja

select * from plant

select DATEPART(dw, '2018-10-02')	
set dateformat dmy
select DATEPART(dw, '02/10/2018')	

select * from tmpersonnel where
personnelno='11828' and validfrom='30/10/2015'

select * from TMReportMapping
Code        Nama Status LongText
----------- ---- ------ --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------
-10         X    1      Tidak ada data Time Recording (Mangkir)
-9               1      Hari Belum Masuk Kerja
1           L1   1      Telat Kategori 1
2           L2   1      Telat Kategori 2
3           L3   1      Telat Kategori 3
4           L4   1      Telat Kategori 4
5           .    1      Masuk Kerja Normal
7           MI   1      Hari Minggu
8           OFF  1      Hari Off Produksi
11          C    1      Cuti Pribadi
12          S    1      Surat Dokter
13          DIS  1      Dispensi
14          D    1      Dinas Luar
15          I    1      Ijin
21          ..   1      Lupa Absen / Absen Manual
22          L0   1      Telat Beralasan
23          P    1      Pulang Awal / Masuk Setengah Hari
26          HB   1      Hari Besar
27          ?    1      Hari Libur tapi ada data Time Recording

select * from paabsences where
personnelno='12644'


*/