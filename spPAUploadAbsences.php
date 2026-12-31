USE [dbHRDprd]
GO
/****** Object:  StoredProcedure [dbo].[spPAUploadAbsences]    Script Date: 18/12/2026 10.20.47 ******/
SET ANSI_NULLS ON
GO
SET QUOTED_IDENTIFIER ON
GO

/*
220118	tambah insertupdate
221128	tambah proteksi cutoff
231121	tambah save + approve1 +approval2
*/

ALTER PROCEDURE [dbo].[spPAUploadAbsences](
	@PersonnelNo varchar(20),
	@ValidFrom datetime,
	@EndDate datetime,
	@TipeAbsen varchar(100),
	@Keterangan varchar(200),
	@UserHR varchar(50)
	,@Roles varchar(50)=null
	,@CompLogin varchar(4)=null
	,@PlantLogin varchar(4)=null
	,@Print char(1)=null
	,@Mode varchar(20)=null
	,@Status varchar(1)=null
	,@apv1status char(1)=null
	,@apv1by varchar(50)=null
	,@apv1date datetime=null
	,@apv2status char(1)=null
	,@apv2by varchar(50)=null
	,@apv2date datetime=null
)
AS
BEGIN
	select @Roles=isnull(@Roles,''),@CompLogin=isnull(@CompLogin,''),@PlantLogin=isnull(@PlantLogin,''),@Print=isnull(@Print,'0'),@Mode=isnull(@Mode,''),@Status=isnull(@Status,'1')--,@apv1status=isnull(@apv1status,''),@apv1by=isnull(@apv1by,''),@apv1date=isnull(@apv1date,'1900-01-01'),@apv2status=isnull(@apv2status,''),@apv2by=isnull(@apv2by,''),@apv2date=isnull(@apv2date,'1900-01-01')

	declare @Valid bit,@shw char(1),@msg varchar(100),@icn varchar(20),@ttl varchar(100),@cnt int,@crudmst varchar(10),@crud varchar(5),@getdate datetime
	select @valid=1,@shw='1',@getdate=getdate()

	
	if @print='1' print '@PersonnelNo	'+char(9)+' : '+@PersonnelNo
	if @print='1' print '@ValidFrom		'+char(9)+' : '+convert(char(8),@ValidFrom,112)
	if @print='1' print '@EndDate		'+char(9)+' : '+convert(char(8),@EndDate,112)
	if @print='1' print '@TipeAbsen		'+char(9)+' : '+@TipeAbsen
	if @print='1' print '@Keterangan		'+char(9)+' : '+@Keterangan
	if @print='1' print '@UserHR			'+char(9)+' : '+@UserHR
	if @print='1' print '@Roles			'+char(9)+' : '+@Roles
	if @print='1' print '@CompLogin		'+char(9)+' : '+@CompLogin
	if @print='1' print '@PlantLogin		'+char(9)+' : '+@PlantLogin
	if @print='1' print '@Print			'+char(9)+' : '+@Print
	if @print='1' print '@Mode			'+char(9)+' : '+@Mode
	if @print='1' print '@Status			'+char(9)+' : '+@Status
	if @print='1' print '@apv1status		'+char(9)+' : '+isnull(@apv1status,'')
	if @print='1' print '@apv1by			'+char(9)+' : '+isnull(@apv1by,'')
	if @print='1' print '@apv1date		'+char(9)+' : '+convert(char(8),isnull(@apv1date,''),112)
	if @print='1' print '@apv2status		'+char(9)+' : '+isnull(@apv2status,'')
	if @print='1' print '@apv2by			'+char(9)+' : '+isnull(@apv2by,'')
	if @print='1' print '@apv2date		'+char(9)+' : '+convert(char(8),isnull(@apv2date,''),112)
	if @print='1' print ''	


	declare @comp varchar(4),@area char(4)
	Select @comp=Comp,@area=PA from PAPersonaldata with(nolock) where PersonnelNo=@personnelno and Status='1'

	if @print='1' print '@comp			'+char(9)+' : '+@comp
	if @print='1' print '@area			'+char(9)+' : '+@area
	if @print='1' print ''	



	create table #trVld(vld bit,shw char(1),msg varchar(100),icn varchar(50),ttl varchar(100))

	-----------------------------------------------------------------------------------------------------------------------------
	----------------------------------------------------------- VALIDATE --------------------------------------------------------
	-----------------------------------------------------------------------------------------------------------------------------

	if @Mode in ('TA30validasi','TM50popupvalidasi','PA10validasi','save')
	begin
		if @print='1' print '# VALIDATE'
		if @Valid=1 
		begin
			if isnull(@ValidFrom,'1900-01-01')='1900-01-01'
			begin
				select @Valid=0,@msg='Start harus diisi  ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end

		if @Valid=1 
		begin
			if isnull(@EndDate,'1900-01-01')='1900-01-01'
			begin
				select @Valid=0,@msg='Finish harus diisi  ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end
		
		if @Valid=1 
		begin
			if @TipeAbsen=''
			begin
				select @Valid=0,@msg='Tipe harus diisi  ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end
		if @Valid=1 
		begin
			select @cnt=count(1) from PAAbsencesType where Status=1  and (Code=@TipeAbsen or Nama=@TipeAbsen)
			if @cnt=0
			begin
				select @Valid=0,@msg='Tipe "'+@TipeAbsen+'" salah',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end

		--211221	mitha sps minta proteksi keterangan dimatikan
		--if @Valid=1 
		--begin
		--	if isnull(@Keterangan,'')=''
		--	begin
		--		select @Valid=0,@msg='Keterangan harus diisi  ',@icn='vbExclamation',@ttl='HRIS'
		--		insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
		--	end
		--end

		if @Valid=1 --> ProteksiAbsAtt
		begin
			select @cnt=0
			Select @cnt=count(1) From PAAttendances With(NoLock) Where PersonnelNo=@PersonnelNo and (@ValidFrom between ValidFrom and EndDate OR @EndDate between ValidFrom and EndDate) and Status='1'
			if @cnt>0 and @Status='1'
			begin
				select @Valid=0,@msg='Sudah ada inputan Attendances, inputan Absences ditolak ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end

		if @Valid=1 --> ProteksiKeterangan
		begin
			if charindex('''',@Keterangan) > 0
			begin
			   select @Valid=0,@msg='Keterangan tdk boleh ada tanda petik satu '''' , inputan Absences ditolak ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end

		end

		if @Valid=1
		begin
			if @ValidFrom>@EndDate
			begin
				select @Valid=0,@msg='Tgl Finish tidak boleh lebih kecil dari Start, inputan Absences ditolak ',@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end

		if @Valid=1
		begin
			If @TipeAbsen='1100' And @Status='1'	--> validasi cuti 
			begin
				declare @sisacuti int , @rencanapakai Int,@year char(4)
				--select @rencanapakai = DateDiff(DAY, @ValidFrom, @EndDate) + 1,@year=cast(year(getdate() ) as varchar)		--> salah jika skrg 17/12/2025, tp mau input tgl 02/01/2026
				select @rencanapakai = DateDiff(DAY, @ValidFrom, @EndDate) + 1,@year=cast(year(@ValidFrom ) as varchar)
				exec spPAValidasiCuti40 @comp,@area,@year,@Personnelno,'1'
				select @sisacuti=SisaCuti from dbTEMP.dbo.tmpCF11 with(nolock)
				select @sisacuti=isnull(@sisacuti,0),@rencanapakai=isnull(@rencanapakai,0)
				if @print='1' print '  @sisacuti		'+char(9)+' : '+cast(@sisacuti as varchar)
				if @print='1' print '  @rencanapakai	'+char(9)+' : '+cast(@rencanapakai as varchar)
				If (@sisacuti <= 0) Or (@sisacuti - @rencanapakai < 0)
				begin
					if @CompLogin='0001' and @PlantLogin='1000' and @Roles='SPV1'
					begin	
						print '  donothing'		--22xxxx Nurul : SPV1 masih bisa input , u hutang cuti
					end
					if @CompLogin='0002' and @PlantLogin='2000' and @Roles='SPV1'
					begin
						print '  donothing'		--220124 tanto hrd sps tdk bs input cuti 35940 des 2021 , krn nik itu masuk 01/2021 dan tdk ada mutasigantinik, dan tika acc
					end
					else
					begin
						select @Valid=0,@msg='Sisa Cuti tidak cukup diambil ',@icn='vbExclamation',@ttl='HRIS (Sisa : '+cast(@sisacuti as varchar)+' | Ambil : '+cast(@rencanapakai as varchar)+' )'
						insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
					end
				end
			end
		end

		if @Valid=1 --> 221128 P.Hendra Email 'Cek validasi inputan'
		begin
			declare	@PeriodeAktif char(6),@VF  datetime,@ED  datetime,@ED31  datetime,@UmurBln int
			select @PeriodeAktif=Periode from PAEOM where Comp=@Comp and Plant=@area and Module='TM'
			select @VF=VF,@ED=ED from fcGetCutoff(@PeriodeAktif,@Comp)
			set @UmurBln = (select DAY(DATEADD(DD,-1,DATEADD(MM,DATEDIFF(MM,-1,@ED ),0))) )
			set @ED31=cast(cast(year(@ED) as char(4))+'-'+cast(month(@ED) as char(2))+'-'+cast(@UmurBln as char(2)) as datetime)
			set @ED31=dateadd(month,1,@ED31)
			if (@ValidFrom between @VF and @ED31 OR @EndDate between @VF and @ED31) -- and @Status='1'
			begin
				print '  valid'
			end
			else
			begin
				select @Valid=0,@msg='Absences hanya boleh diinput tgl '+convert(varchar,@VF,103)+' s/d '+convert(varchar,@ED31,103),@icn='vbExclamation',@ttl='HRIS'

				--if @UserHR='ADIT' select @Valid=1,@shw='0',@msg=''		--update #trVld set vld=1,Shw='0',msg=''

				insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
			end
		end
		
		if @Mode in ('TA30validasi')
		begin
			if @Valid=1 
			begin
				Select @crudmst=TMcrudABS From Setting With(NoLock) Where Comp=@CompLogin and Plant=@PlantLogin
				Select @cnt=count(1) From PAAbsences With(NoLock) Where PersonnelNo=@PersonnelNo and @ValidFrom between ValidFrom and EndDate 
				select @crud='cr'
				if @cnt>0 select @crud='u' 
				if charindex(@crud,@crudmst) <=0
				begin
					if @crud='cr' select @msg='Plant anda tidak diijinkan input absences'
					if @crud='u' select @msg='Plant anda tidak diijinkan edit absences'
					if @crud='d' select @msg='Plant anda tidak diijinkan menonaktifkan absences'
					select @Valid=0,@icn='vbExclamation',@ttl='HRIS'
					insert into #trVld values (@Valid,@shw,@msg,@icn,@ttl)
				end
			end
		end

		

		if @Mode in ('TA30validasi','TM50popupvalidasi','PA10validasi')	select vld,shw,msg,icn,ttl from #trVld with(nolock)
	end		--if @Mode in ('TA30validasi','TM50popupvalidasi')


	-----------------------------------------------------------------------------------------------------------------------------
	------------------------------------------------------------ SAVE -----------------------------------------------------------
	-----------------------------------------------------------------------------------------------------------------------------

	if @Mode in ('','InsertUpdate','InsertUpdateWeb','save') --> '' original u PA10 Attendances (Hendy) , 'InsertUpdate' tambah select #trVld
	begin
		if @print='1' print '# SAVE'

		declare @Own varchar(50),@WebPerdin bit
		select @Own=Own from ServerIni with(nolock)
		
		if @Valid=1
		begin
			begin try	
				begin transaction	
				set dateformat dmy
				declare @AbsenceType varchar(10)
				set @cnt = 0
				set @cnt = (select count(1) from PAAbsences with(nolock) where 
							PersonnelNo = @PersonnelNo and ValidFrom = @ValidFrom )--and EndDate = @EndDate)

				if @TipeAbsen in ('CUTI PRIBADI','1100')	set @AbsenceType = ('1100')
				if @TipeAbsen in ('SURAT DOKTER','1200')	set @AbsenceType = ('1200')
				if @TipeAbsen in ('DISPENSASI','1300')		set @AbsenceType = ('1300')
				if @TipeAbsen in ('DINAS LUAR','1400')		set @AbsenceType = ('1400')
				if @TipeAbsen in ('MANGKIR','5100')			set @AbsenceType = ('5100')
				if @TipeAbsen in ('IJIN','5200')			set @AbsenceType = ('5200')
				if @print='1' print '  Jumlah data: ' + cast(@cnt as varchar(10))

				if @cnt = 0
				begin
					print '  cnt = 0'
					if @mode in ('','InsertUpdate')		--Added by Lutfi 17/03/2022 HRIS Desktop
					begin
						print '  insert mode blank and InsertUpdate'
						/*        jika webperdin aktif (tanobel SGP HO + input Dinas Luar), maka
						-- 260402 disable auto approve PAAbsences
						-- 260407 update status perdin_mst dan t_kasbonmst jadi R 
						*/
						select @WebPerdin=0
						if @Own='tanobel' and @Comp='0001' and @Area='1000' and @AbsenceType='1400' select @WebPerdin=1
						print '@WebPerdin'
						print @WebPerdin
						if @WebPerdin=0	insert into PAAbsences(PersonnelNo,ValidFrom,EndDate,crtd,crby,chgd,chby,status,AbsenceType,ShortText,approval,approval2) values(@PersonnelNo,@ValidFrom,@EndDate,@getdate,@UserHR,@getdate,@UserHR,1,@AbsenceType,@Keterangan,1,1)
						if @WebPerdin=1	insert into PAAbsences(PersonnelNo,ValidFrom,EndDate,crtd,crby,chgd,chby,status,AbsenceType,ShortText) values(@PersonnelNo,@ValidFrom,@EndDate,@getdate,@UserHR,@getdate,@UserHR,1,@AbsenceType,@Keterangan)
						--if @WebPerdin=1	insert into PAAbsences(PersonnelNo,ValidFrom,EndDate,crtd,crby,chgd,chby,status,AbsenceType,ShortText,approval,approval2) values(@PersonnelNo,@ValidFrom,@EndDate,@getdate,@UserHR,@getdate,@UserHR,1,@AbsenceType,@Keterangan,1,1)
						if @WebPerdin=1	exec spWebPerdin 'update','absences',@PersonnelNo,@ValidFrom,@EndDate,'live','0'		
						
					end
					if @mode='InsertUpdateWeb'
					begin
						print '  insert mode InsertUpdateWeb'
						insert into PAAbsences(PersonnelNo,ValidFrom,EndDate,crtd,crby,chgd,chby,status,AbsenceType,ShortText,approval,approval2)
											values(@PersonnelNo,@ValidFrom,@EndDate,@getdate,@UserHR,@getdate,@UserHR,1,@AbsenceType,@Keterangan,0,0)
					end
					if upper(@mode)=upper('save')	--insert via hris menu pt90
					begin
						print 'insert mode save'
						--if isnull(@apv1status,'')='' and isnull(@apv2status,'')=''
						--begin
						--	print '  insert mode save without approve'
						--end
						--else
						--begin
						--	print '  insert mode save with approve'
						--end
						insert into PAAbsences(PersonnelNo,ValidFrom,EndDate,crtd,crby,chgd,chby,status,AbsenceType,ShortText,approval,approvalby,approvaldate,approval2,approval2by,approval2date)
							values(@PersonnelNo,@ValidFrom,@EndDate,@getdate,@UserHR,@getdate,@UserHR,0,@AbsenceType,@Keterangan,@apv1status,@apv1by,@apv1date,@apv2status,@apv2by,@apv2date)
					end
				end

				if @cnt > 0 
				begin
					print '  cnt > 0'
					if @UserHR='WEB'
					begin
						print '  update via web'
						update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=@Status,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where 
						PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom --and EndDate=@EndDate
					end
					if @UserHR<>'WEB'		--> HRIS Desktop
					begin
						print '         via non web'
						if upper(@mode) in ('',upper('InsertUpdate'))
						begin
							print '  update mode blank and InsertUpdate'
							--update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=@Status,approval=1,approval2=1,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where 
							--PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom --and EndDate=@EndDate

							select @WebPerdin=0
							if @Own='tanobel' and @Comp='0001' and @Area='1000' and @AbsenceType='1400' select @WebPerdin=1
						
							--260525 dicky : jika hrd pusat (Anna) input di hris bisa auto approve
							--if @WebPerdin=0	update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=@Status,approval=1,approval2=1,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom
							--if @WebPerdin=1	update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=@Status,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom
							update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=@Status,approval=1,approval2=1,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom
							if @WebPerdin=1	exec spWebPerdin 'update','absences',@PersonnelNo,@ValidFrom,@EndDate,'live','0'		
						end
						if upper(@mode) in ('save')
						begin
							if isnull(@apv1status,'')='' and isnull(@apv2status,'')=''
							begin
								print '  update mode save without approve'
								update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,Status=0,Chby=@UserHR,Chgd=@getdate,EndDate=@EndDate where 
								PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom --and EndDate=@EndDate
							end
							else
							begin
								print '  update save with approve'
								declare @old_apv1status bit,@old_apv1by varchar(50),@old_apv1date datetime,@old_apv2status bit,@old_apv2by varchar(50),@old_apv2date datetime
								select @old_apv1status=approval,@old_apv1by=approvalby,@old_apv1date=approvaldate,@old_apv2status=approval2,@old_apv2by=Approval2By,@old_apv2date=Approval2Date from PAAbsences with(nolock) where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom --and EndDate=@EndDate
								if @print='1' print '  @apv1status			'+char(9)+' : '+isnull(@apv1status,'?')
								if @print='1' print '  @apv2status			'+char(9)+' : '+isnull(@apv2status,'?')
								if @print='1' print '  @old_apv1status		'+char(9)+' : '+isnull(cast(@old_apv1status as char),'')
								if @print='1' print '  @old_apv1by			'+char(9)+' : '+isnull(@old_apv1by,'')
								if @print='1' print '  @old_apv1date			'+char(9)+' : '+convert(char(8),isnull(@old_apv1date,''),112)
								if @print='1' print '  @old_apv2status		'+char(9)+' : '+isnull(cast(@old_apv2status as char),'')
								if @print='1' print '  @old_apv2by			'+char(9)+' : '+isnull(@old_apv2by,'')
								if @print='1' print '  @old_apv2date			'+char(9)+' : '+convert(char(8),isnull(@old_apv2date,''),112)
								if @print='1' print ''	
								if @apv1status=''	select @apv1status=@old_apv1status,@apv1by=@old_apv1by,@apv1date=@old_apv1date
								if @apv2status=''	select @apv2status=@old_apv2status,@apv2by=@old_apv2by,@apv2date=@old_apv2date

								if @apv1status='' select @apv1status=null
								if @apv1by='' select @apv1by=null
								if @apv1date='1900-01-01' select @apv1date=null
								if @apv2status='' select @apv2status=null
								if @apv2by='' select @apv2by=null
								if @apv2date='1900-01-01' select @apv2date=null

								update PAAbsences set AbsenceType=@AbsenceType,ShortText=@Keterangan,[Status]=0,Approval=@apv1status,ApprovalBy=@apv1by,ApprovalDate=@apv1date,Approval2=@apv2status,Approval2By=@apv2by,Approval2Date=@apv2date,Chby=@UserHR,Chgd=@getdate where 
								PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom --and EndDate=@EndDate

							end
							
						end
					
					end

				end

				if upper(@mode)=upper('save')	
				begin
					print '  validate status'
					update PAAbsences with(updlock) set Status=1 where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom and EndDate=@EndDate and Approval=1 and Approval2=1

					select @status=status from PAAbsences with(nolock) where PersonnelNo=@PersonnelNo and ValidFrom=@ValidFrom and EndDate=@EndDate
					if @print='1' print '  @apv1status			'+char(9)+' : '+@apv1status
					if @print='1' print '  @apv2status			'+char(9)+' : '+@apv2status
					if @print='1' print '  @Status				'+char(9)+' : '+@Status
				end

				if upper(@mode)=upper('save')	select @shw='1'
				if upper(@mode)<>upper('save')	select @shw='0'

				select @msg='Save Berhasil',@icn='vbInformation',@ttl='Done'		
				insert into #trVld values (0,@shw,@msg,@icn,@ttl)					--> Valid = 0 show msgbox | 1 hide
				commit transaction
				
			end try
			begin catch
				print '  err'
				rollback transaction
				select @shw='1',@msg='Data Gagal Tersimpan '+char(13)+ERROR_MESSAGE(),@icn='vbExclamation',@ttl='HRIS'
				insert into #trVld values (1,@shw,@msg,@icn,@ttl)					--> Valid = 0 show msgbox | 1 hide
			end catch

			if @Mode in ('','InsertUpdate','InsertUpdateWeb','save') select vld,shw,msg,icn,ttl from #trVld with(nolock)
		end
		if @Valid=0
		begin
			select vld,shw,msg,icn,ttl from #trVld with(nolock)
		end
		
	end		--if @Mode='' --> original u PA10 Attendances (Hendy)


	

	if @Mode in ('TA30validafter','TM50popupvalidafter','PA10validafter')
	begin
		print 'under construction'
	end

	if @Mode='cekapproval'
	begin
		declare @aComp char(4),@aArea char(4),@aType varchar(10),@aSection varchar(200),@apv1 char(1),@apv2 char(1),@apv3 char(1),@apv4 char(1),@apv5 char(1),@apv1code varchar(50),@apv2code varchar(50),@apv3code varchar(50),@apv4code varchar(50),@apv5code varchar(50),@apv1area varchar(50),@apv2area varchar(50),@apv3area varchar(50),@apv4area varchar(50),@apv5area varchar(50),@aPersonnelNo varchar(20)

		select @aComp=b.Comp,@aArea=PA,@aType=AbsenceType,@aSection=Section from PAAbsences a with(nolock) inner join PAPersonalData b with(nolock) on b.PersonnelNo=a.PersonnelNo left join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo and c.Status=1 where 
		a.PersonnelNo=@PersonnelNo and a.ValidFrom=@ValidFrom and a.Status=1 and b.Status=1

		select @apv1=apv1,@apv2=apv2,@apv3=apv3,@apv4=apv4,@apv5=apv5 from OMApprove20 where Comp=@aComp and ApvGroup='SIK' and ApvType=@aType and Status=1
		
		select @apv1code = Apv1, @apv1area = Apv1Area, @apv2code = Apv2, @apv2area = Apv2Area, @apv3code = Apv3, @apv3area = Apv3Area, @apv4code = Apv4, @apv4area = Apv4Area, @apv5code = Apv5, @apv5area = Apv5Area
		from OMApprove10 where Comp=@aComp and Area=@aArea and Code=@aSection and Status=1  and ApvGroup='SIK'

		select @msg='Need Approve'

		if @apv1='1'
		begin 
			set @aPersonnelNo=null
			select @aPersonnelNo=b.PersonnelNo from PAPersonalData b with(nolock) inner join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo  where 
			b.PA=@apv1area and c.Section=@apv1code and b.Status=1 and c.Status=1
			select @msg=@msg+' - 1 ('+isnull(@aPersonnelNo,'?')+')'
		end

		if @apv2='1'
		begin 
			set @aPersonnelNo=null
			select @aPersonnelNo=b.PersonnelNo from PAPersonalData b with(nolock) inner join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo  where 
			b.PA=@apv2area and c.Section=@apv2code and b.Status=1 and c.Status=1
			select @msg=@msg+' - 2 ('+isnull(@aPersonnelNo,'?')+')'
		end

		if @apv3='1'
		begin 
			set @aPersonnelNo=null
			select @aPersonnelNo=b.PersonnelNo from PAPersonalData b with(nolock) inner join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo  where 
			b.PA=@apv3area and c.section=@apv3code and b.status=1 and c.status=1
			select @msg=@msg+' - 3 ('+isnull(@aPersonnelNo,'?')+')'
		end

		if @apv4='1'
		begin 
			set @aPersonnelNo=null
			select @aPersonnelNo=b.PersonnelNo from PAPersonalData b with(nolock) inner join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo  where 
			b.PA=@apv4area and c.Section=@apv4code and b.Status=1 and c.Status=1
			select @msg=@msg+' - 4 ('+isnull(@aPersonnelNo,'?')+')'
		end

		if @apv5='1'
		begin 
			set @aPersonnelNo=null
			select @aPersonnelNo=b.PersonnelNo from PAPersonalData b with(nolock) inner join PAOrgAssignment10 c with(nolock) on c.PersonnelNo=b.PersonnelNo  where 
			b.PA=@apv5area and c.Section=@apv5code and b.Status=1 and c.Status=1
			select @msg=@msg+' - 5 ('+isnull(@aPersonnelNo,'?')+')'
		end

		select msg=@msg

	end
	
END



/*

exec spPAUploadAbsences '11625','2021-11-05','2021-11-05','','','ADIT','SPV1','0001','1000','1','TM50popupvalidasi','1'
exec spPAUploadAbsences '11625','2026-01-02','2026-01-02','1100','tes','ADIT','SPV1','0001','1000','1','TM50popupvalidasi','1'			--> cuti


exec spPAUploadAbsences '11625','2021-11-30','2021-11-30','1300','--','ADIT','SPV1','0001','1000','0','TM50popupvalafter','1' 

SAVE
exec spPAUploadAbsences '12345','2023-11-24','2023-11-24','1100','test','TEST','SPV1','0001','1000','1','save','1','','','','','',''

SAVE+APPROVE
exec spPAUploadAbsences '12345','2023-11-24','2023-11-24','1100','test','TEST','SPV1','0001','1000','1','save','1','1','11625','2023-11-22 11:52:20','','',''
exec spPAUploadAbsences '12345','2023-11-24','2023-11-24','1100','test','TEST','SPV1','0001','1000','1','save','1','1','11625','2023-11-22 11:52:20','1','11625','2023-11-22 13:18:00'

TM50
exec spPAUploadAbsences '11625','2022-01-18','2022-01-18','1100','keterangan','TEST','SPV1','0001','1000','1','TM50popupvalidasi','1'
exec spPAUploadAbsences '11625','2022-01-18','2022-01-18','1100','keterangan','TEST','SPV1','0001','1000','0','InsertUpdate','1'
exec spPAUploadAbsences '11625','2022-01-18','2022-01-18','1400','keterangan','TEST','SPV1','0001','1000','0','InsertUpdate','0'
 
TA30
exec spPAUploadAbsences '11625','2022-01-18','2022-01-18','1100','tes','TEST','SPV1','0001','1000','0','TA30validasi','1'
--update lewat tableadapter
exec spPAUploadAbsences '11625','2022-01-18','2022-01-18','1100','tes','TEST','SPV1','0001','1000','0','TA30validafter','1'

SIK
exec spPAUploadAbsences '11625','2021-11-30','2021-12-30','1400','tes','ADIT','SPV1','0001','1000','1','cekapproval','1'

select * from paabsencestype

select * from paabsences where 
--delete paabsences where 
personnelno='11625' and validfrom='2022-01-18'

select * from paattendances where 
--delete paattendances where 
personnelno='11625' and validfrom='2022-01-18'

Select TMcrudABS,* From Setting With(NoLock) Where 
--update Setting set TMcrudABS='crud' where
comp='0001' and plant='1000'

*/