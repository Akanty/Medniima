ALTER TABLE `tblparent`
  ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `tblteacher`
  ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `tblstudents`
  ADD COLUMN `must_change_password` tinyint(1) NOT NULL DEFAULT 0;
